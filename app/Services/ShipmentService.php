<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor): Shipment {
            $origin = Location::findOrFail($data['origin_location_id']);

            $items = $data['items'] ?? [];
            $weightFromItems = collect($items)->sum(fn (array $item) => (float) ($item['weight_kg'] ?? 0) * (int) ($item['quantity'] ?? 1));
            $volumeFromItems = collect($items)->sum(fn (array $item) => (float) ($item['volume_cbm'] ?? 0) * (int) ($item['quantity'] ?? 1));

            $expectedDeparture = Carbon::parse($data['expected_departure_at']);
            $expectedArrival = Carbon::parse($data['expected_arrival_at']);
            $estimatedArrival = ! empty($data['estimated_arrival_at'])
                ? Carbon::parse($data['estimated_arrival_at'])
                : $expectedArrival->copy();

            $shipment = new Shipment([
                'shipment_number' => $data['shipment_number'] ?? $this->generateShipmentNumber(),
                'reference_number' => $data['reference_number'] ?? null,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $origin->id,
                'destination_location_id' => $data['destination_location_id'],
                'current_location_id' => $origin->id,
                'cargo_type' => $data['cargo_type'],
                'description' => $data['description'] ?? null,
                'total_weight_kg' => $data['total_weight_kg'] ?? ($weightFromItems > 0 ? $weightFromItems : 0),
                'total_volume_cbm' => $data['total_volume_cbm'] ?? ($volumeFromItems > 0 ? $volumeFromItems : 0),
                'current_status' => 'CREATED',
                'expected_departure_at' => $expectedDeparture,
                'expected_arrival_at' => $expectedArrival,
                'estimated_arrival_at' => $estimatedArrival,
                'created_by' => $actor->id,
            ]);

            $this->etaService->sync($shipment, save: false);
            $shipment->save();

            foreach ($items as $item) {
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'sku' => $item['sku'] ?? null,
                    'name' => $item['name'],
                    'quantity' => $item['quantity'] ?? 1,
                    'weight_kg' => $item['weight_kg'] ?? 0,
                    'volume_cbm' => $item['volume_cbm'] ?? 0,
                    'hs_code' => $item['hs_code'] ?? null,
                    'declared_value_usd' => $item['declared_value_usd'] ?? 0,
                ]);
            }

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $origin->id,
                'event_type' => 'STATUS_UPDATE',
                'status' => 'CREATED',
                'location_name' => "{$origin->name} ({$origin->code}), {$origin->country}",
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'description' => 'Pesanan pengiriman didaftarkan pada sistem CargoTrace.',
                'occurred_at' => now(),
                'created_by' => $actor->id,
            ]);

            $this->auditService->log(
                'SHIPMENT_CREATED',
                Shipment::class,
                $shipment->id,
                null,
                $shipment->only(['shipment_number', 'customer_id', 'carrier_id', 'origin_location_id', 'destination_location_id', 'current_status']),
                $actor
            );

            if ($shipment->customer) {
                $this->notificationService->notify(
                    $shipment->customer,
                    'SYSTEM',
                    "Pengiriman Baru {$shipment->shipment_number} Dibuat",
                    "Pengiriman Anda dari {$origin->city} ({$origin->country}) telah terdaftar.",
                    $shipment
                );
            }

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'currentLocation', 'items']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor): Shipment {
            $oldValues = $shipment->only([
                'carrier_id',
                'destination_location_id',
                'cargo_type',
                'description',
                'total_weight_kg',
                'total_volume_cbm',
                'expected_departure_at',
                'expected_arrival_at',
                'estimated_arrival_at',
            ]);

            $shipment->fill($data);
            $this->etaService->sync($shipment);

            $this->auditService->log(
                'SHIPMENT_UPDATED',
                Shipment::class,
                $shipment->id,
                $oldValues,
                $shipment->only(array_keys($oldValues)),
                $actor
            );

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'currentLocation']);
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor): void {
            $snapshot = $shipment->only(['shipment_number', 'current_status']);
            $shipment->delete();

            $this->auditService->log(
                'SHIPMENT_DELETED',
                Shipment::class,
                $shipment->id,
                $snapshot,
                null,
                $actor
            );
        });
    }

    public function generateShipmentNumber(): string
    {
        do {
            $number = 'CT-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
        } while (Shipment::withTrashed()->where('shipment_number', $number)->exists());

        return $number;
    }
}

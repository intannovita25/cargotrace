<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    /**
     * Append a historical tracking event and validate status transitions & chronology.
     *
     * @param  array<string, mixed>  $data
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor): TrackingEvent {
            $shipment->refresh();

            $newStatus = strtoupper((string) ($data['status'] ?? $shipment->current_status));
            $currentStatus = $shipment->current_status;

            $this->validateTransition($currentStatus, $newStatus);

            $occurredAt = isset($data['occurred_at'])
                ? Carbon::parse($data['occurred_at'])
                : now();

            $latestEvent = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->orderByDesc('id')->first();
            if ($latestEvent && $occurredAt->lt($latestEvent->occurred_at)) {
                throw ValidationException::withMessages([
                    'occurred_at' => [
                        "Waktu kejadian ({$occurredAt->toIso8601String()}) tidak boleh lebih awal dari event terakhir ({$latestEvent->occurred_at->toIso8601String()}).",
                    ],
                ]);
            }

            $location = ! empty($data['location_id'])
                ? Location::find($data['location_id'])
                : null;

            $locationName = $data['location_name']
                ?? ($location ? "{$location->name} ({$location->code}), {$location->country}" : 'Titik Transit Global');

            $latitude = $data['latitude'] ?? $location?->latitude;
            $longitude = $data['longitude'] ?? $location?->longitude;

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $location?->id,
                'event_type' => strtoupper((string) ($data['event_type'] ?? 'STATUS_UPDATE')),
                'status' => $newStatus,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $data['description'],
                'occurred_at' => $occurredAt,
                'created_by' => $actor->id,
            ]);

            $oldState = [
                'current_status' => $shipment->current_status,
                'current_location_id' => $shipment->current_location_id,
                'estimated_arrival_at' => $shipment->estimated_arrival_at?->toIso8601String(),
            ];

            $shipment->current_status = $newStatus;
            if ($location) {
                $shipment->current_location_id = $location->id;
            }
            if (! empty($data['estimated_arrival_at'])) {
                $shipment->estimated_arrival_at = Carbon::parse($data['estimated_arrival_at']);
            }
            if ($newStatus === 'DELIVERED' && ! $shipment->actual_arrival_at) {
                $shipment->actual_arrival_at = $occurredAt;
                $shipment->estimated_arrival_at = $occurredAt;
            }

            $wasDelayed = $shipment->is_delayed;
            $this->etaService->sync($shipment);

            $this->auditService->log(
                'TRACKING_EVENT_ADDED',
                Shipment::class,
                $shipment->id,
                $oldState,
                [
                    'current_status' => $shipment->current_status,
                    'current_location_id' => $shipment->current_location_id,
                    'estimated_arrival_at' => $shipment->estimated_arrival_at?->toIso8601String(),
                    'tracking_event_id' => $event->id,
                ],
                $actor
            );

            if ($shipment->customer) {
                $this->notificationService->notify(
                    $shipment->customer,
                    $shipment->is_delayed && ! $wasDelayed ? 'DELAY' : 'STATUS',
                    "Pengiriman {$shipment->shipment_number}: {$newStatus}",
                    "Status diperbarui di {$locationName} — {$data['description']}",
                    $shipment
                );
            }

            return $event->load(['location', 'creator']);
        });
    }

    public function validateTransition(string $currentStatus, string $newStatus): void
    {
        $validStatuses = config('cargotrace.statuses', []);
        if (! in_array($newStatus, $validStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => ["Invalid status '{$newStatus}'."],
            ]);
        }

        // Allowing a location ping with the same non-terminal status keeps timeline accurate.
        if ($newStatus === $currentStatus) {
            if (in_array($currentStatus, config('cargotrace.terminal_statuses', ['DELIVERED', 'CANCELLED']), true)) {
                throw ValidationException::withMessages([
                    'status' => ["Shipment is already in terminal status '{$currentStatus}' and cannot receive further updates."],
                ]);
            }

            return;
        }

        $allowed = config("cargotrace.transitions.{$currentStatus}", []);
        if (! in_array($newStatus, $allowed, true)) {
            $allowedText = empty($allowed) ? 'none (terminal state)' : implode(', ', $allowed);
            throw ValidationException::withMessages([
                'status' => [
                    "Invalid status transition from '{$currentStatus}' to '{$newStatus}'. Allowed next statuses: {$allowedText}.",
                ],
            ]);
        }
    }
}

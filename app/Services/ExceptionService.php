<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function report(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor): ShipmentException {
            $detectedAt = isset($data['detected_at'])
                ? Carbon::parse($data['detected_at'])
                : now();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => strtoupper((string) $data['exception_type']),
                'severity' => strtoupper((string) ($data['severity'] ?? 'MEDIUM')),
                'status' => 'OPEN',
                'title' => $data['title'],
                'description' => $data['description'],
                'detected_at' => $detectedAt,
                'reported_by' => $actor->id,
            ]);

            $latestLocation = $shipment->currentLocation;
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $latestLocation?->id,
                'event_type' => 'EXCEPTION',
                'status' => $shipment->current_status,
                'location_name' => $latestLocation
                    ? "{$latestLocation->name} ({$latestLocation->code}), {$latestLocation->country}"
                    : 'Global Transit Corridor',
                'latitude' => $latestLocation?->latitude,
                'longitude' => $latestLocation?->longitude,
                'description' => "[{$exception->exception_type} / {$exception->severity}] {$exception->title}: {$exception->description}",
                'occurred_at' => $detectedAt,
                'created_by' => $actor->id,
            ]);

            $this->auditService->log(
                'EXCEPTION_REPORTED',
                ShipmentException::class,
                $exception->id,
                null,
                $exception->only(['shipment_id', 'exception_type', 'severity', 'status', 'title']),
                $actor
            );

            if ($shipment->customer) {
                $this->notificationService->notify(
                    $shipment->customer,
                    'EXCEPTION',
                    "Peringatan pada {$shipment->shipment_number}: {$exception->exception_type}",
                    "{$exception->title} (Tingkat {$exception->severity}) — {$exception->description}",
                    $shipment
                );
            }

            return $exception->load(['reporter', 'shipment']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStatus(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor): ShipmentException {
            $newStatus = strtoupper((string) $data['status']);
            $allowedStatuses = config('cargotrace.exception_statuses', ['OPEN', 'INVESTIGATING', 'RESOLVED']);

            if (! in_array($newStatus, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Invalid exception status '{$newStatus}'."],
                ]);
            }

            if ($exception->status === 'RESOLVED' && $newStatus !== 'RESOLVED') {
                throw ValidationException::withMessages([
                    'status' => ['Resolved exceptions cannot be reopened directly; log a new exception instead.'],
                ]);
            }

            $old = $exception->only(['status', 'resolution_notes', 'resolved_at']);

            $exception->status = $newStatus;
            if (array_key_exists('resolution_notes', $data)) {
                $exception->resolution_notes = $data['resolution_notes'];
            }
            if ($newStatus === 'RESOLVED' && ! $exception->resolved_at) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
            }
            $exception->save();

            $this->auditService->log(
                'EXCEPTION_UPDATED',
                ShipmentException::class,
                $exception->id,
                $old,
                $exception->only(['status', 'resolution_notes', 'resolved_at']),
                $actor
            );

            if ($exception->shipment?->customer && $newStatus === 'RESOLVED') {
                $this->notificationService->notify(
                    $exception->shipment->customer,
                    'EXCEPTION',
                    "Gangguan Diselesaikan pada {$exception->shipment->shipment_number}",
                    "{$exception->title} telah berstatus RESOLVED.",
                    $exception->shipment
                );
            }

            return $exception->fresh(['reporter', 'resolver', 'shipment']);
        });
    }
}

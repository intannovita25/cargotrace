<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;

class EtaService
{
    public function getThresholdHours(): float
    {
        $configured = SystemSetting::getValue(
            'delay_threshold_hours',
            config('cargotrace.delay_threshold_hours', 0)
        );

        return max(0, (float) $configured);
    }

    /**
     * Evaluasi deterministik ETA terhadap Expected Arrival.
     *
     * @return array<string, mixed>
     */
    public function evaluate(Shipment $shipment): array
    {
        $thresholdHours = $this->getThresholdHours();
        $lowMax = (float) config('cargotrace.severity_bands.low_max_hours', 6);
        $mediumMax = (float) config('cargotrace.severity_bands.medium_max_hours', 24);

        $expected = $shipment->expected_arrival_at;
        $reference = $shipment->actual_arrival_at ?? $shipment->estimated_arrival_at;

        if (! $expected || ! $reference) {
            return [
                'is_delayed' => false,
                'delay_minutes' => 0,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'threshold_hours' => $thresholdHours,
                'delay_reason' => 'Menunggu pembaruan waktu perkiraan tiba (ETA).',
            ];
        }

        if ($reference->lessThanOrEqualTo($expected)) {
            $earlyMinutes = (int) $reference->diffInMinutes($expected);
            $earlyHours = round($earlyMinutes / 60, 2);

            return [
                'is_delayed' => false,
                'delay_minutes' => 0,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'threshold_hours' => $thresholdHours,
                'delay_reason' => $earlyMinutes > 0
                    ? "Tepat waktu ({$earlyHours} jam lebih awal dari target tiba; batas toleransi {$thresholdHours} jam)."
                    : "Tepat waktu (sesuai jadwal target tiba; batas toleransi {$thresholdHours} jam).",
            ];
        }

        $delayMinutes = (int) $expected->diffInMinutes($reference);
        $delayHours = round($delayMinutes / 60, 2);

        if ($delayHours <= $thresholdHours) {
            return [
                'is_delayed' => false,
                'delay_minutes' => $delayMinutes,
                'delay_hours' => $delayHours,
                'delay_severity' => 'NONE',
                'threshold_hours' => $thresholdHours,
                'delay_reason' => "Selisih +{$delayHours} jam masih berada dalam batas toleransi ({$thresholdHours} jam).",
            ];
        }

        $severity = match (true) {
            $delayHours <= $lowMax => 'LOW',
            $delayHours <= $mediumMax => 'MEDIUM',
            default => 'HIGH',
        };

        return [
            'is_delayed' => true,
            'delay_minutes' => $delayMinutes,
            'delay_hours' => $delayHours,
            'delay_severity' => $severity,
            'threshold_hours' => $thresholdHours,
            'delay_reason' => "Perkiraan/aktual tiba melewati jadwal target sebesar {$delayHours} jam (batas toleransi: {$thresholdHours} jam, tingkat keparahan: {$severity}).",
        ];
    }

    public function sync(Shipment $shipment, bool $save = true): Shipment
    {
        $result = $this->evaluate($shipment);

        $shipment->is_delayed = $result['is_delayed'];
        $shipment->delay_minutes = $result['delay_minutes'];
        $shipment->delay_severity = $result['delay_severity'];
        $shipment->delay_reason = $result['delay_reason'];

        if ($save) {
            $shipment->save();
        }

        return $shipment;
    }
}

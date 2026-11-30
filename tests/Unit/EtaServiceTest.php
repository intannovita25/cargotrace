<?php

namespace Tests\Unit;

use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_deterministic_delay_severity_bands(): void
    {
        $etaService = app(EtaService::class);
        $expected = now();

        $onTime = new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->subHour(),
        ]);
        $this->assertFalse($etaService->evaluate($onTime)['is_delayed']);
        $this->assertSame('NONE', $etaService->evaluate($onTime)['delay_severity']);

        $lowDelay = new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(4),
        ]);
        $this->assertTrue($etaService->evaluate($lowDelay)['is_delayed']);
        $this->assertSame('LOW', $etaService->evaluate($lowDelay)['delay_severity']);

        $medDelay = new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(14),
        ]);
        $this->assertSame('MEDIUM', $etaService->evaluate($medDelay)['delay_severity']);

        $highDelay = new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(30),
        ]);
        $this->assertSame('HIGH', $etaService->evaluate($highDelay)['delay_severity']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingEtaAndExceptionTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleShipment(): array
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::create([
            'name' => 'COSCO',
            'code' => 'COSCO',
            'transport_mode' => 'SEA',
            'country' => 'China',
        ]);
        $origin = Location::create([
            'name' => 'Shanghai Port',
            'code' => 'CNSHA',
            'city' => 'Shanghai',
            'country' => 'China',
            'continent' => 'Asia',
            'type' => 'PORT',
            'latitude' => 31.2304,
            'longitude' => 121.4737,
        ]);
        $destination = Location::create([
            'name' => 'Port of Los Angeles',
            'code' => 'USLAX',
            'city' => 'Los Angeles',
            'country' => 'United States',
            'continent' => 'North America',
            'type' => 'PORT',
            'latitude' => 33.7405,
            'longitude' => -118.2719,
        ]);

        $shipment = app(ShipmentService::class)->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Machinery',
            'expected_departure_at' => now()->subDays(2)->toIso8601String(),
            'expected_arrival_at' => now()->addDays(5)->toIso8601String(),
        ], $operator);

        return compact('operator', 'customer', 'shipment', 'destination');
    }

    public function test_invalid_status_transition_and_terminal_revert_are_rejected(): void
    {
        $ctx = $this->createSampleShipment();
        Sanctum::actingAs($ctx['operator']);

        // CREATED -> DELIVERED directly is invalid
        $this->postJson("/api/shipments/{$ctx['shipment']->id}/tracking", [
            'status' => 'DELIVERED',
            'description' => 'Invalid jump',
            'occurred_at' => now()->addMinute()->toIso8601String(),
        ])->assertStatus(422);

        // Valid chain: CREATED -> BOOKED -> IN_TRANSIT -> DELIVERED
        $this->postJson("/api/shipments/{$ctx['shipment']->id}/tracking", [
            'status' => 'BOOKED',
            'description' => 'Booked vessel',
            'occurred_at' => now()->addMinutes(5)->toIso8601String(),
        ])->assertStatus(201);

        $this->postJson("/api/shipments/{$ctx['shipment']->id}/tracking", [
            'status' => 'IN_TRANSIT',
            'description' => 'Departed Shanghai',
            'occurred_at' => now()->addMinutes(10)->toIso8601String(),
        ])->assertStatus(201);

        $this->postJson("/api/shipments/{$ctx['shipment']->id}/tracking", [
            'status' => 'DELIVERED',
            'location_id' => $ctx['destination']->id,
            'description' => 'Delivered at LA',
            'occurred_at' => now()->addMinutes(15)->toIso8601String(),
        ])->assertStatus(201);

        // Terminal status DELIVERED cannot revert to IN_TRANSIT
        $this->postJson("/api/shipments/{$ctx['shipment']->id}/tracking", [
            'status' => 'IN_TRANSIT',
            'description' => 'Revert attempt',
            'occurred_at' => now()->addMinutes(20)->toIso8601String(),
        ])->assertStatus(422);

        // Historical tracking events are append-only (4 events preserved)
        $this->getJson("/api/shipments/{$ctx['shipment']->id}/tracking")
            ->assertStatus(200)
            ->assertJsonCount(4, 'data');
    }

    public function test_eta_delay_flag_triggers_when_estimated_arrival_exceeds_expected(): void
    {
        $ctx = $this->createSampleShipment();
        Sanctum::actingAs($ctx['operator']);

        $newEta = $ctx['shipment']->expected_arrival_at->copy()->addHours(10);

        $this->postJson("/api/shipments/{$ctx['shipment']->id}/tracking", [
            'status' => 'BOOKED',
            'description' => 'Schedule revised by carrier (+10h)',
            'occurred_at' => now()->addMinutes(5)->toIso8601String(),
            'estimated_arrival_at' => $newEta->toIso8601String(),
        ])->assertStatus(201);

        $this->getJson("/api/shipments/{$ctx['shipment']->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.is_delayed', true)
            ->assertJsonPath('data.delay_severity', 'MEDIUM');
    }

    public function test_external_weather_api_failure_is_handled_gracefully(): void
    {
        $ctx = $this->createSampleShipment();
        Sanctum::actingAs($ctx['customer']);

        Http::fake([
            '*' => Http::response(['error' => 'Service unavailable'], 503),
        ]);

        $this->getJson("/api/shipments/{$ctx['shipment']->id}/weather")
            ->assertStatus(200)
            ->assertJsonPath('weather.available', false);
    }
}

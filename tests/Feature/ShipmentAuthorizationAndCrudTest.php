<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentAuthorizationAndCrudTest extends TestCase
{
    use RefreshDatabase;

    private function seedBaseEntities(): array
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAERSK',
            'transport_mode' => 'SEA',
            'country' => 'Denmark',
        ]);

        $origin = Location::create([
            'name' => 'Tanjung Priok',
            'code' => 'IDJKT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'continent' => 'Asia',
            'type' => 'PORT',
            'latitude' => -6.1025,
            'longitude' => 106.8806,
        ]);

        $destination = Location::create([
            'name' => 'Port of Rotterdam',
            'code' => 'NLRTM',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'continent' => 'Europe',
            'type' => 'PORT',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
        ]);

        return compact('admin', 'operator', 'customerA', 'customerB', 'carrier', 'origin', 'destination');
    }

    public function test_operator_can_create_shipment_and_validation_enforces_rules(): void
    {
        $data = $this->seedBaseEntities();
        Sanctum::actingAs($data['operator']);

        // Invalid payload: same origin and destination + missing cargo_type
        $this->postJson('/api/shipments', [
            'customer_id' => $data['customerA']->id,
            'carrier_id' => $data['carrier']->id,
            'origin_location_id' => $data['origin']->id,
            'destination_location_id' => $data['origin']->id,
        ])->assertStatus(422);

        // Valid payload
        $response = $this->postJson('/api/shipments', [
            'customer_id' => $data['customerA']->id,
            'carrier_id' => $data['carrier']->id,
            'origin_location_id' => $data['origin']->id,
            'destination_location_id' => $data['destination']->id,
            'cargo_type' => 'Electronics',
            'total_weight_kg' => 5000,
            'total_volume_cbm' => 20,
            'expected_departure_at' => now()->toIso8601String(),
            'expected_arrival_at' => now()->addDays(14)->toIso8601String(),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.current_status', 'CREATED')
            ->assertJsonPath('data.cargo_type', 'Electronics');

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $response->json('data.id'),
            'status' => 'CREATED',
        ]);
    }

    public function test_customer_cannot_create_shipment_or_view_another_customers_shipment(): void
    {
        $data = $this->seedBaseEntities();
        Sanctum::actingAs($data['operator']);

        $created = $this->postJson('/api/shipments', [
            'customer_id' => $data['customerA']->id,
            'carrier_id' => $data['carrier']->id,
            'origin_location_id' => $data['origin']->id,
            'destination_location_id' => $data['destination']->id,
            'cargo_type' => 'Coffee Beans',
            'expected_departure_at' => now()->toIso8601String(),
            'expected_arrival_at' => now()->addDays(10)->toIso8601String(),
        ])->json('data');

        // Customer B attempts to view Customer A's shipment -> 403 Forbidden
        Sanctum::actingAs($data['customerB']);
        $this->getJson("/api/shipments/{$created['id']}")->assertStatus(403);

        // Customer B attempts to create a shipment -> 403 Forbidden
        $this->postJson('/api/shipments', [
            'customer_id' => $data['customerB']->id,
            'carrier_id' => $data['carrier']->id,
            'origin_location_id' => $data['origin']->id,
            'destination_location_id' => $data['destination']->id,
            'cargo_type' => 'Textiles',
            'expected_departure_at' => now()->toIso8601String(),
            'expected_arrival_at' => now()->addDays(10)->toIso8601String(),
        ])->assertStatus(403);

        // Customer A can view their own shipment -> 200 OK
        Sanctum::actingAs($data['customerA']);
        $this->getJson("/api/shipments/{$created['id']}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $created['id']);
    }

    public function test_only_admin_can_create_carriers_and_locations(): void
    {
        $data = $this->seedBaseEntities();

        Sanctum::actingAs($data['operator']);
        $this->postJson('/api/carriers', [
            'name' => 'DHL',
            'code' => 'DHL',
            'transport_mode' => 'AIR',
            'country' => 'Germany',
        ])->assertStatus(403);

        Sanctum::actingAs($data['admin']);
        $this->postJson('/api/carriers', [
            'name' => 'DHL',
            'code' => 'DHL',
            'transport_mode' => 'AIR',
            'country' => 'Germany',
        ])->assertStatus(201);
    }
}

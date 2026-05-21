<?php

declare(strict_types=1);

namespace Tests\Feature;

use Domain\Driver\Enums\DriverStatus;
use Domain\Driver\Models\Entities\Driver;
use Domain\Order\Enums\OrderStatus;
use Domain\Order\Models\Entities\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigns_pending_order_to_nearest_available_driver(): void
    {
        $order = Order::factory()->pending()->pickupAt(24.7136, 46.6753)->create();

        $far = Driver::factory()->available()->at(25.4500, 46.6753)->create();
        $near = Driver::factory()->available()->at(24.7400, 46.6800)->create();
        Driver::factory()->busy()->at(24.7140, 46.6760)->create();
        $response = $this->postJson("/api/orders/{$order->id}/assign");
        $response->assertOk()
            ->assertJsonPath('order_id', $order->id)
            ->assertJsonPath('status', OrderStatus::Assigned->value)
            ->assertJsonPath('driver.id', $near->id);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'driver_id' => $near->id,
            'status' => OrderStatus::Assigned->value,
        ]);
        $this->assertSame(DriverStatus::Busy, $near->fresh()->status);
        $this->assertSame(DriverStatus::Available, $far->fresh()->status);
    }

    public function test_returns_conflict_when_order_is_already_assigned(): void
    {
        $driver = Driver::factory()->busy()->create();
        $order = Order::factory()->assignedTo($driver->id)->create();
        $response = $this->postJson("/api/orders/{$order->id}/assign");
        $response->assertStatus(409)
            ->assertJsonStructure(['message']);
    }

    public function test_returns_not_found_when_order_does_not_exist(): void
    {
        $response = $this->postJson('/api/orders/9999/assign');
        $response->assertStatus(404)
            ->assertJsonStructure(['message']);
    }

    public function test_returns_unprocessable_when_no_available_driver_exists(): void
    {
        $order = Order::factory()->pending()->create();
        Driver::factory()->count(3)->busy()->create();
        Driver::factory()->count(2)->offline()->create();

        $response = $this->postJson("/api/orders/{$order->id}/assign");

        $response->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::Pending->value,
            'driver_id' => null,
        ]);
    }

    public function test_ignores_drivers_without_a_location(): void
    {
        $order = Order::factory()->pending()->pickupAt(24.7136, 46.6753)->create();

        Driver::factory()->available()->withoutLocation()->create();
        $withLocation = Driver::factory()->available()->at(24.7200, 46.6800)->create();

        $response = $this->postJson("/api/orders/{$order->id}/assign");

        $response->assertOk()
            ->assertJsonPath('driver.id', $withLocation->id);
    }

    public function test_response_includes_distance_in_km(): void
    {
        $order = Order::factory()->pending()->pickupAt(24.7136, 46.6753)->create();
        Driver::factory()->available()->at(24.7236, 46.6753)->create(); // ~1.11 km north

        $response = $this->postJson("/api/orders/{$order->id}/assign");

        $response->assertOk();
        $distance = $response->json('distance_km');
        $this->assertIsNumeric($distance);
        $this->assertGreaterThan(0.5, $distance);
        $this->assertLessThan(2.0, $distance);
    }
}

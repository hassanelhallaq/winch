<?php

declare(strict_types=1);

namespace Tests\Feature;

use Domain\Driver\Models\Entities\Driver;
use Domain\Order\Enums\OrderStatus;
use Domain\Order\Models\Entities\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_orders_for_a_driver_with_pagination(): void
    {
        $driver = Driver::factory()->busy()->create();
        Order::factory()
            ->count(25)
            ->state(fn () => [
                'driver_id' => $driver->id,
                'status' => OrderStatus::Completed,
                'assigned_at' => now(),
            ])
            ->create();

        $response = $this->getJson("/api/drivers/{$driver->id}/orders?per_page=10");

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
                'links',
            ])
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonCount(10, 'data');
    }

    public function test_filters_orders_by_status(): void
    {
        $driver = Driver::factory()->busy()->create();
        Order::factory()->count(3)->state(fn () => ['driver_id' => $driver->id, 'status' => OrderStatus::Completed])->create();
        Order::factory()->count(2)->state(fn () => ['driver_id' => $driver->id, 'status' => OrderStatus::Assigned, 'assigned_at' => now()])->create();
        Order::factory()->count(1)->state(fn () => ['driver_id' => $driver->id, 'status' => OrderStatus::Cancelled])->create();

        $response = $this->getJson("/api/drivers/{$driver->id}/orders?status[]=completed");

        $response->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(3, 'data');

        foreach ($response->json('data') as $row) {
            $this->assertSame(OrderStatus::Completed->value, $row['status']);
        }
    }

    public function test_supports_multiple_status_filters(): void
    {
        $driver = Driver::factory()->busy()->create();
        Order::factory()->count(2)->state(fn () => ['driver_id' => $driver->id, 'status' => OrderStatus::Completed])->create();
        Order::factory()->count(2)->state(fn () => ['driver_id' => $driver->id, 'status' => OrderStatus::Assigned, 'assigned_at' => now()])->create();
        Order::factory()->count(2)->state(fn () => ['driver_id' => $driver->id, 'status' => OrderStatus::Cancelled])->create();

        $response = $this->getJson(
            "/api/drivers/{$driver->id}/orders?status[]=completed&status[]=assigned"
        );

        $response->assertOk()->assertJsonPath('meta.total', 4);
    }

    public function test_rejects_invalid_status_values(): void
    {
        $driver = Driver::factory()->busy()->create();

        $response = $this->getJson("/api/drivers/{$driver->id}/orders?status[]=banana");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status.0']);
    }

    public function test_returns_404_when_driver_does_not_exist(): void
    {
        $response = $this->getJson('/api/drivers/9999/orders');

        $response->assertStatus(404);
    }

    public function test_only_returns_orders_belonging_to_requested_driver(): void
    {
        $mine = Driver::factory()->busy()->create();
        $other = Driver::factory()->busy()->create();

        Order::factory()->count(3)->state(fn () => ['driver_id' => $mine->id, 'status' => OrderStatus::Completed])->create();
        Order::factory()->count(4)->state(fn () => ['driver_id' => $other->id, 'status' => OrderStatus::Completed])->create();

        $response = $this->getJson("/api/drivers/{$mine->id}/orders");

        $response->assertOk()->assertJsonPath('meta.total', 3);

        foreach ($response->json('data') as $row) {
            $this->assertSame($mine->id, $row['driver_id']);
        }
    }
}

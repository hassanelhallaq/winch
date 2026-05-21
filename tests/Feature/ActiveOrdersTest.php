<?php

declare(strict_types=1);

namespace Tests\Feature;

use Domain\Driver\Models\Entities\Driver;
use Domain\Order\Enums\OrderStatus;
use Domain\Order\Models\Entities\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_pending_orders_for_the_dispatcher_board(): void
    {
        $driver = Driver::factory()->busy()->create();

        Order::factory()->count(3)->pending()->create();
        Order::factory()->count(2)->state(fn () => ['driver_id' => $driver->id, 'status' => OrderStatus::Assigned, 'assigned_at' => now()])->create();
        Order::factory()->count(2)->state(fn () => ['driver_id' => $driver->id, 'status' => OrderStatus::Completed])->create();

        $response = $this->getJson('/api/orders/active');

        $response->assertOk()->assertJsonCount(3, 'data');

        foreach ($response->json('data') as $row) {
            $this->assertSame(OrderStatus::Pending->value, $row['status']);
        }
    }
}

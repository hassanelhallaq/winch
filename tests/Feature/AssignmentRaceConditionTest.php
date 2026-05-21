<?php

declare(strict_types=1);

namespace Tests\Feature;

use Domain\Driver\Models\Entities\Driver;
use Domain\Order\Contracts\OrderAssignmentContract;
use Domain\Order\Enums\OrderStatus;
use Domain\Order\Exceptions\OrderAlreadyAssignedException;
use Domain\Order\Models\Entities\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;


class AssignmentRaceConditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_second_assignment_of_same_order_is_rejected(): void
    {
        Driver::factory()->available()->at(24.7140, 46.6760)->create();
        $order = Order::factory()->pending()->pickupAt(24.7136, 46.6753)->create();

        /** @var OrderAssignmentContract $assigner */
        $assigner = $this->app->make(OrderAssignmentContract::class);

        $first = $assigner->assign($order->id);
        $this->assertSame(OrderStatus::Assigned->value, $first['status']);

        $this->expectException(OrderAlreadyAssignedException::class);
        $assigner->assign($order->id);
    }

    public function test_driver_becomes_busy_after_assignment_and_is_excluded_from_next_pick(): void
    {
        $closest = Driver::factory()->available()->at(24.7140, 46.6755)->create();
        $next = Driver::factory()->available()->at(24.7200, 46.6800)->create();

        $orderA = Order::factory()->pending()->pickupAt(24.7136, 46.6753)->create();
        $orderB = Order::factory()->pending()->pickupAt(24.7136, 46.6753)->create();

        /** @var OrderAssignmentContract $assigner */
        $assigner = $this->app->make(OrderAssignmentContract::class);

        $resA = $assigner->assign($orderA->id);
        $resB = $assigner->assign($orderB->id);

        $this->assertSame($closest->id, $resA['driver']['id']);
        // Closest driver is now busy; second order must go to the next nearest.
        $this->assertSame($next->id, $resB['driver']['id']);
    }

    public function test_final_state_is_consistent_after_repeated_calls(): void
    {
        Driver::factory()->available()->at(24.7140, 46.6760)->create();
        $order = Order::factory()->pending()->pickupAt(24.7136, 46.6753)->create();

        /** @var OrderAssignmentContract $assigner */
        $assigner = $this->app->make(OrderAssignmentContract::class);

        $first = $assigner->assign($order->id);

        // Subsequent attempts must not change the assignment.
        for ($i = 0; $i < 3; $i++) {
            try {
                $assigner->assign($order->id);
                $this->fail('Second assignment should have failed.');
            } catch (OrderAlreadyAssignedException) {
                // expected
            }
        }

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'driver_id' => $first['driver']['id'],
            'status' => OrderStatus::Assigned->value,
        ]);
    }
}

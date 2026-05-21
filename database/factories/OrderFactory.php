<?php

declare(strict_types=1);

namespace Database\Factories;

use Domain\Order\Enums\OrderStatus;
use Domain\Order\Models\Entities\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    private const RIYADH_LAT = 24.7136;
    private const RIYADH_LNG = 46.6753;

    public function definition(): array
    {
        $pickup  = $this->nearby(self::RIYADH_LAT, self::RIYADH_LNG, 12.0);
        $dropoff = $this->nearby($pickup[0], $pickup[1], 8.0);

        return [
            'customer_name'  => fake()->name(),
            'customer_phone' => fake()->numerify('+9665########'),
            'pickup_lat'     => $pickup[0],
            'pickup_lng'     => $pickup[1],
            'dropoff_lat'    => $dropoff[0],
            'dropoff_lng'    => $dropoff[1],
            'status'         => OrderStatus::Pending,
            'driver_id'      => null,
            'assigned_at'    => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status'      => OrderStatus::Pending,
            'driver_id'   => null,
            'assigned_at' => null,
        ]);
    }

    public function assignedTo(int $driverId): static
    {
        return $this->state(fn () => [
            'status'      => OrderStatus::Assigned,
            'driver_id'   => $driverId,
            'assigned_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => OrderStatus::Completed]);
    }

    public function pickupAt(float $lat, float $lng): static
    {
        return $this->state(fn () => ['pickup_lat' => $lat, 'pickup_lng' => $lng]);
    }

    /** @return array{0: float, 1: float} */
    private function nearby(float $lat, float $lng, float $radiusKm): array
    {
        $dLat = (mt_rand(-1000, 1000) / 1000) * ($radiusKm / 111);
        $dLng = (mt_rand(-1000, 1000) / 1000) * ($radiusKm / (111 * cos(deg2rad($lat))));

        return [round($lat + $dLat, 7), round($lng + $dLng, 7)];
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use Domain\Driver\Enums\DriverStatus;
use Domain\Driver\Models\Entities\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    protected $model = Driver::class;

    // Riyadh center, used as the anchor for seed locations.
    private const RIYADH_LAT = 24.7136;
    private const RIYADH_LNG = 46.6753;

    public function definition(): array
    {
        [$lat, $lng] = $this->nearby(self::RIYADH_LAT, self::RIYADH_LNG, 15.0);

        return [
            'name'                => fake()->name(),
            'email'               => fake()->unique()->safeEmail(),
            'phone'               => fake()->numerify('+9665########'),
            'status'              => DriverStatus::Available,
            'current_lat'         => $lat,
            'current_lng'         => $lng,
            'location_updated_at' => now(),
        ];
    }

    public function available(): static
    {
        return $this->state(fn () => ['status' => DriverStatus::Available]);
    }

    public function busy(): static
    {
        return $this->state(fn () => ['status' => DriverStatus::Busy]);
    }

    public function offline(): static
    {
        return $this->state(fn () => ['status' => DriverStatus::Offline]);
    }

    public function at(float $lat, float $lng): static
    {
        return $this->state(fn () => [
            'current_lat'         => $lat,
            'current_lng'         => $lng,
            'location_updated_at' => now(),
        ]);
    }

    public function withoutLocation(): static
    {
        return $this->state(fn () => [
            'current_lat'         => null,
            'current_lng'         => null,
            'location_updated_at' => null,
        ]);
    }

    /** @return array{0: float, 1: float} */
    private function nearby(float $lat, float $lng, float $radiusKm): array
    {
        $dLat = (mt_rand(-1000, 1000) / 1000) * ($radiusKm / 111);
        $dLng = (mt_rand(-1000, 1000) / 1000) * ($radiusKm / (111 * cos(deg2rad($lat))));

        return [round($lat + $dLat, 7), round($lng + $dLng, 7)];
    }
}

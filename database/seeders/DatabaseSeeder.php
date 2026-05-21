<?php

declare(strict_types=1);

namespace Database\Seeders;

use Domain\Driver\Models\Entities\Driver;
use Domain\Order\Models\Entities\Order;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Driver::factory()->count(12)->available()->create();
        Driver::factory()->count(4)->busy()->create();
        Driver::factory()->count(4)->offline()->create();

        Order::factory()->count(20)->pending()->create();

        // some historical completed orders so the driver-orders endpoint has data
        $drivers = Driver::query()->limit(3)->get();
        foreach ($drivers as $driver) {
            Order::factory()
                ->count(6)
                ->completed()
                ->state(fn () => [
                    'driver_id'   => $driver->id,
                    'assigned_at' => now()->subDays(rand(1, 30)),
                ])
                ->create();
        }
    }
}

<?php

declare(strict_types=1);

use Domain\Driver\Enums\DriverStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 32)->nullable();
            $table->string('status', 16)->default(DriverStatus::Offline->value);


            $table->decimal('current_lat', 10, 7)->nullable();
            $table->decimal('current_lng', 10, 7)->nullable();

            $table->timestamp('location_updated_at')->nullable();
            $table->timestamps();

            $table->index('status');
             $table->index(['status', 'current_lat', 'current_lng'], 'drivers_status_geo_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};

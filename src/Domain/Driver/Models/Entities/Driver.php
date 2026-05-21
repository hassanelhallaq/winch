<?php

 
namespace Domain\Driver\Models\Entities;

use Database\Factories\DriverFactory;
use Domain\Driver\Enums\DriverStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property DriverStatus $status
 * @property float|null $current_lat
 * @property float|null $current_lng
 * @property Carbon|null $location_updated_at
 *
 * @method static Builder<static> available()
 */
class Driver extends Model
{
    use HasFactory;

    protected $table = 'drivers';

    protected $guarded = ['id'];

    protected $casts = [
        'status'              => DriverStatus::class,
        'current_lat'         => 'float',
        'current_lng'         => 'float',
        'location_updated_at' => 'datetime',
    ];

    protected static function newFactory(): DriverFactory
    {
        return DriverFactory::new();
    }

    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('status', DriverStatus::Available->value)
            ->whereNotNull('current_lat')
            ->whereNotNull('current_lng');
    }

    public function markBusy(): void
    {
        $this->status = DriverStatus::Busy;
        $this->save();
    }

    public function markAvailable(): void
    {
        $this->status = DriverStatus::Available;
        $this->save();
    }
}

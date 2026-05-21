<?php

declare(strict_types=1);

namespace Domain\Order\Models\Entities;

use Database\Factories\OrderFactory;
use Domain\Driver\Models\Entities\Driver;
use Domain\Order\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $customer_name
 * @property string|null $customer_phone
 * @property float $pickup_lat
 * @property float $pickup_lng
 * @property float $dropoff_lat
 * @property float $dropoff_lng
 * @property OrderStatus $status
 * @property int|null $driver_id
 * @property Carbon|null $assigned_at
 * @property Carbon|null $created_at
 *
 * @method static Builder<static> pending()
 * @method static Builder<static> active()
 */
class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $guarded = ['id'];

    protected $casts = [
        'status'      => OrderStatus::class,
        'pickup_lat'  => 'float',
        'pickup_lng'  => 'float',
        'dropoff_lat' => 'float',
        'dropoff_lng' => 'float',
        'assigned_at' => 'datetime',
    ];

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', OrderStatus::Pending->value);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereIn('status', [
            OrderStatus::Assigned->value,
            OrderStatus::InProgress->value,
        ]);
    }

    public function isPending(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    public function assignTo(Driver $driver): void
    {
        $this->driver_id = $driver->id;
        $this->status = OrderStatus::Assigned;
        $this->assigned_at = Carbon::now();
        $this->save();
    }
}

<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Resources;

use Domain\Order\Models\Entities\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'customer_name'  => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'pickup'         => ['lat' => (float) $this->pickup_lat, 'lng' => (float) $this->pickup_lng],
            'dropoff'        => ['lat' => (float) $this->dropoff_lat, 'lng' => (float) $this->dropoff_lng],
            'status'         => $this->status->value,
            'driver_id'      => $this->driver_id,
            'assigned_at'    => $this->assigned_at?->toIso8601String(),
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}

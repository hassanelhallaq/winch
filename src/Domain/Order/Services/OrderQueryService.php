<?php

declare(strict_types=1);

namespace Domain\Order\Services;

use Domain\Order\Contracts\OrderQueryContract;
use Domain\Order\Models\Entities\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class OrderQueryService implements OrderQueryContract
{
    public function forDriver(int $driverId, array $statuses = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $statuses = array_values(array_filter($statuses, 'is_string'));
        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);

        return Order::query()
            ->where('driver_id', $driverId)
            ->when($statuses !== [], fn ($q) => $q->whereIn('status', $statuses))
            ->orderByDesc('created_at')
            ->paginate(perPage: $perPage, page: $page);
    }

    public function dispatchable(): Collection
    {
        return Order::query()
            ->pending()
            ->orderBy('created_at')
            ->get();
    }
}

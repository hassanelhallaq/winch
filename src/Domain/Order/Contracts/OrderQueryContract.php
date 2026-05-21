<?php

 
namespace Domain\Order\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface OrderQueryContract
{

    public function forDriver(int $driverId, array $statuses = [], int $perPage = 15, int $page = 1);

    public function dispatchable();
}

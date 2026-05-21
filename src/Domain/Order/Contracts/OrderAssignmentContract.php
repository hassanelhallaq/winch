<?php

 
namespace Domain\Order\Contracts;

interface OrderAssignmentContract
{

    public function assign(int $orderId): array;
}

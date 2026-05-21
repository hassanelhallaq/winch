<?php


namespace Domain\Order\Exceptions;

use Domain\Order\Enums\OrderStatus;
use RuntimeException;

class OrderAlreadyAssignedException extends RuntimeException
{
    public static function withStatus(int $orderId, OrderStatus $status): self
    {
        return new self("Order {$orderId} is not pending (status: {$status->value}).");
    }
}

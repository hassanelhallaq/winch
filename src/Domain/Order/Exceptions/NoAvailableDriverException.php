<?php


namespace Domain\Order\Exceptions;

use RuntimeException;

class NoAvailableDriverException extends RuntimeException
{
    public static function forOrder(int $orderId): self
    {
        return new self("No available driver for order {$orderId}.");
    }
}

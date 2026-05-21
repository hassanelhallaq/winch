<?php

declare(strict_types=1);

namespace Domain\Order\Exceptions;

use RuntimeException;

class OrderNotFoundException extends RuntimeException
{
    public static function withId(int $id): self
    {
        return new self("Order {$id} not found.");
    }
}

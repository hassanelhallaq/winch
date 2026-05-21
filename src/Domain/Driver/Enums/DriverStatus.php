<?php

namespace Domain\Driver\Enums;

enum DriverStatus: string
{
    case Available = 'available';
    case Busy = 'busy';
    case Offline = 'offline';
}

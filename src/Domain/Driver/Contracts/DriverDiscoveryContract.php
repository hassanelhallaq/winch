<?php


namespace Domain\Driver\Contracts;

interface DriverDiscoveryContract
{

    public function findNearestAvailable(
        float $pickupLat,
        float $pickupLng,
        int $limit = 5,
        ?float $maxKm = 50.0,
    ): array;
}

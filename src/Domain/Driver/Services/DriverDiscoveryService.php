<?php

 
namespace Domain\Driver\Services;

use Domain\Driver\Contracts\DriverDiscoveryContract;
use Domain\Driver\Enums\DriverStatus;
use Illuminate\Database\Connection;

final class DriverDiscoveryService implements DriverDiscoveryContract
{

    public function __construct(private Connection $db) {}

    public function findNearestAvailable(
        float $pickupLat,
        float $pickupLng,
        int $limit = 5,
        ?float $maxKm = 50.0,
    ): array {
        $radius = $maxKm ?? 50.0;
        [$minLat, $maxLat, $minLng, $maxLng] = $this->calculation($pickupLat, $pickupLng, $radius);

        return $this->scan($pickupLat, $pickupLng, $minLat, $maxLat, $minLng, $maxLng, $limit);
    }

    private function scan(
        float $lat,
        float $lng,
        float $minLat,
        float $maxLat,
        float $minLng,
        float $maxLng,
        int $limit,
    ): array {
        $sql = <<<'SQL'
            SELECT id, name, current_lat, current_lng,
                (6371 * acos(LEAST(1.0, GREATEST(-1.0,
                    cos(radians(:lat)) * cos(radians(current_lat))
                    * cos(radians(current_lng) - radians(:lng))
                    + sin(radians(:lat)) * sin(radians(current_lat))
                )))) AS distance_km
            FROM drivers
            WHERE status = :status
              AND current_lat IS NOT NULL
              AND current_lng IS NOT NULL
              AND current_lat BETWEEN :min_lat AND :max_lat
              AND current_lng BETWEEN :min_lng AND :max_lng
            ORDER BY distance_km ASC
            LIMIT :lim
        SQL;

        $rows = $this->db->select($sql, [
            'lat'     => $lat,
            'lng'     => $lng,
            'status'  => DriverStatus::Available->value,
            'min_lat' => $minLat,
            'max_lat' => $maxLat,
            'min_lng' => $minLng,
            'max_lng' => $maxLng,
            'lim'     => $limit,
        ]);

        return array_map(fn($r) => [
            'id'          => (int) $r->id,
            'name'        => (string) $r->name,
            'lat'         => (float) $r->current_lat,
            'lng'         => (float) $r->current_lng,
            'distance_km' => (float) $r->distance_km,
        ], $rows);
    }


    private function calculation(float $lat, float $lng, float $radiusKm): array
    {
        $dLat = $radiusKm / 111.0;
        $dLng = $radiusKm / (111.0 * max(abs(cos(deg2rad($lat))), 0.01));

        return [
            max(-90.0,  $lat - $dLat),
            min(90.0,   $lat + $dLat),
            max(-180.0, $lng - $dLng),
            min(180.0,  $lng + $dLng),
        ];
    }
}

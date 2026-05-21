<?php


namespace Domain\Order\Services;

use Domain\Driver\Contracts\DriverDiscoveryContract;
use Domain\Driver\Enums\DriverStatus;
use Domain\Driver\Models\Entities\Driver;
use Domain\Order\Contracts\OrderAssignmentContract;
use Domain\Order\Exceptions\NoAvailableDriverException;
use Domain\Order\Exceptions\OrderAlreadyAssignedException;
use Domain\Order\Exceptions\OrderNotFoundException;
use Domain\Order\Models\Entities\Order;
use Illuminate\Database\ConnectionInterface;
use LogicException;

final class OrderAssignmentService implements OrderAssignmentContract
{
    public function __construct(
        private ConnectionInterface $db,
        private DriverDiscoveryContract $discovery,
    ) {}

    public function assign(int $orderId): array
    {
        return $this->db->transaction(function () use ($orderId): array {
            $order = $this->lockOrder($orderId);

            $candidates = $this->discovery->findNearestAvailable(
                pickupLat: (float) $order->pickup_lat,
                pickupLng: (float) $order->pickup_lng,
                limit: 5,
                maxKm: 100.0,
            );

            if ($candidates === []) {
                throw NoAvailableDriverException::forOrder($orderId);
            }

            $driver = $this->lockFirstAvailable($candidates);

            if ($driver === null) {

                throw NoAvailableDriverException::forOrder($orderId);
            }

            $picked = $this->candidateOf($candidates, $driver->id);

            $order->assignTo($driver);
            $driver->markBusy();

            return [
                'order_id'    => $order->id,
                'status'      => $order->status->value,
                'driver'      => ['id' => $driver->id, 'name' => $driver->name],
                'distance_km' => round((float) $picked['distance_km'], 3),
                'assigned_at' => $order->assigned_at->toIso8601String(),
            ];
        });
    }

    private function lockOrder(int $orderId): Order
    {
         $order = Order::query()->lockForUpdate()->find($orderId);

        if ($order === null) {
            throw OrderNotFoundException::withId($orderId);
        }

        if (! $order->isPending()) {
            throw OrderAlreadyAssignedException::withStatus($orderId, $order->status);
        }

        return $order;
    }

    /**
     * @param  list<array{id:int,name:string,lat:float,lng:float,distance_km:float}>  $candidates
     */
    private function lockFirstAvailable(array $candidates): ?Driver
    {
        foreach ($candidates as $c) {
            /** @var Driver|null $driver */
            $driver = Driver::query()
                ->where('id', $c['id'])
                ->where('status', DriverStatus::Available->value)
                ->lockForUpdate()
                ->first();

            if ($driver !== null) {
                return $driver;
            }
        }

        return null;
    }

    private function candidateOf(array $candidates, int $driverId): array
    {
        foreach ($candidates as $c) {
            if ($c['id'] === $driverId) {
                return $c;
            }
        }

        throw new LogicException("Locked driver {$driverId} not in candidate set");
    }
}

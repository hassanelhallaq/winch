<?php


namespace Presentation\Dispatcher\Controllers;

use Domain\Driver\Models\Entities\Driver;
use Domain\Order\Contracts\OrderQueryContract;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Presentation\Dispatcher\Requests\DriverOrdersRequest;
use Presentation\Dispatcher\Resources\OrderResource;

final class DriverController extends Controller
{
    public function orders(
        int $id,
        DriverOrdersRequest $request,
        OrderQueryContract $orders,
    ) {
        Driver::query()->findOrFail($id);

        $page = $orders->forDriver(
            driverId: $id,
            statuses: $request->statuses(),
            perPage: $request->perPage(),
            page: $request->pageNumber(),
        );

        return OrderResource::collection($page);
    }
}

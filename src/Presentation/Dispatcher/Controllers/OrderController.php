<?php


namespace Presentation\Dispatcher\Controllers;

use Domain\Order\Contracts\OrderAssignmentContract;
use Domain\Order\Contracts\OrderQueryContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Presentation\Dispatcher\Resources\OrderResource;

final class OrderController extends Controller
{
    public function active(OrderQueryContract $orders)
    {
        return OrderResource::collection($orders->dispatchable());
    }

    public function assign(int $id, OrderAssignmentContract $assignment)
    {
        return response()->json($assignment->assign($id));
    }
}

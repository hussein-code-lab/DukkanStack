<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use DukkanStack\Modules\Order\Actions\CancelOrderAction;
use DukkanStack\Modules\Order\Actions\PlaceOrderAction;
use DukkanStack\Modules\Order\Http\Requests\CancelOrderRequest;
use DukkanStack\Modules\Order\Http\Requests\PlaceOrderRequest;
use DukkanStack\Modules\Order\Http\Resources\OrderResource;
use DukkanStack\Modules\Order\Queries\GetOrderQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(PlaceOrderRequest $request, PlaceOrderAction $action): JsonResponse
    {
        $order = $action->handle($request->toDTO());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(string $id, Request $request, GetOrderQuery $query): OrderResource
    {
        $authId = $request->user()?->getAuthIdentifier();
        $actorUserId = is_numeric($authId) ? (int) $authId : null;

        return new OrderResource(
            $query->execute($id, actorUserId: $actorUserId, enforceOwnership: true),
        );
    }

    public function cancel(string $id, CancelOrderRequest $request, CancelOrderAction $action): OrderResource
    {
        return new OrderResource($action->handle($request->toDTO($id)));
    }
}

<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Http\Controllers;

use App\Http\Controllers\Controller;
use DukkanStack\Modules\Shipping\Actions\CreateShipmentAction;
use DukkanStack\Modules\Shipping\Http\Requests\CreateShipmentRequest;
use DukkanStack\Modules\Shipping\Http\Resources\ShipmentResource;
use Illuminate\Http\JsonResponse;

class ShipmentController extends Controller
{
    public function store(CreateShipmentRequest $request, CreateShipmentAction $action): JsonResponse
    {
        $shipment = $action->handle($request->toDTO());

        return (new ShipmentResource($shipment))
            ->response()
            ->setStatusCode(201);
    }
}

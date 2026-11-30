<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use DukkanStack\Modules\Payment\Actions\InitiatePaymentAction;
use DukkanStack\Modules\Payment\Http\Requests\InitiatePaymentRequest;
use DukkanStack\Modules\Payment\Http\Resources\PaymentResource;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function initiate(InitiatePaymentRequest $request, InitiatePaymentAction $action): JsonResponse
    {
        $payment = $action->handle($request->toDTO());
        $statusCode = $payment->idempotentReplay ? 200 : 201;

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode($statusCode);
    }
}

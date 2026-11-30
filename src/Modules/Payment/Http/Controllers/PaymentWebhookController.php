<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use DukkanStack\Modules\Payment\Actions\ProcessPaymentWebhookAction;
use DukkanStack\Modules\Payment\Http\Requests\ProcessWebhookRequest;
use DukkanStack\Modules\Payment\Http\Resources\PaymentResource;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    public function handle(string $gateway, ProcessWebhookRequest $request, ProcessPaymentWebhookAction $action): JsonResponse
    {
        $result = $action->handle($request->toDTO($gateway));

        return response()->json([
            'status' => 'ok',
            'event_id' => $result->eventId,
            'gateway' => $result->gateway,
            'duplicate' => $result->duplicate,
            'payment' => $result->payment !== null
                ? (new PaymentResource($result->payment))->toArray($request)
                : null,
        ]);
    }
}

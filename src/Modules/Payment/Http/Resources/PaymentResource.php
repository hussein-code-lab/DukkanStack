<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Http\Resources;

use DukkanStack\Modules\Payment\DTOs\PaymentDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read PaymentDTO $resource
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'order_id' => $this->resource->orderId,
            'order_number' => $this->resource->orderNumber,
            'gateway' => $this->resource->gateway,
            'status' => $this->resource->status->value,
            'amount' => $this->resource->amount->jsonSerialize(),
            'provider_reference' => $this->resource->providerReference,
            'checkout_url' => $this->resource->checkoutUrl,
            'idempotency_key' => $this->resource->idempotencyKey,
            'idempotent_replay' => $this->resource->idempotentReplay,
            'paid_at' => $this->resource->paidAt?->format(DATE_ATOM),
        ];
    }
}

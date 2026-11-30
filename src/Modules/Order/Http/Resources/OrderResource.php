<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Http\Resources;

use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\DTOs\OrderItemDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read OrderDTO $resource
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'order_number' => $this->resource->orderNumber,
            'status' => $this->resource->status->value,
            'customer_email' => $this->resource->customerEmail,
            'customer_phone' => $this->resource->customerPhone,
            'shipping_address' => $this->resource->shippingAddress->toArray(),
            'subtotal' => $this->resource->subtotal->jsonSerialize(),
            'discount' => $this->resource->discount->jsonSerialize(),
            'tax' => $this->resource->tax->jsonSerialize(),
            'shipping_fee' => $this->resource->shippingFee->jsonSerialize(),
            'total' => $this->resource->total->jsonSerialize(),
            'coupon_code' => $this->resource->couponCode,
            'payment_reference' => $this->resource->paymentReference,
            'cancellation_reason' => $this->resource->cancellationReason,
            'items' => array_map(
                static fn (OrderItemDTO $item): array => (new OrderItemResource($item))->toArray($request),
                $this->resource->items,
            ),
            'paid_at' => $this->resource->paidAt?->format(DATE_ATOM),
            'shipped_at' => $this->resource->shippedAt?->format(DATE_ATOM),
            'delivered_at' => $this->resource->deliveredAt?->format(DATE_ATOM),
            'cancelled_at' => $this->resource->cancelledAt?->format(DATE_ATOM),
            'created_at' => $this->resource->createdAt?->format(DATE_ATOM),
        ];
    }
}

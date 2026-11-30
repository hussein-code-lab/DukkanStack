<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Http\Resources;

use DukkanStack\Modules\Cart\DTOs\CartItemDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read CartSummaryDTO $resource
 */
class CartSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'cart_id' => $this->resource->cartId,
            'total_quantity' => $this->resource->totalQuantity,
            'items' => array_map(
                static fn (CartItemDTO $item): array => (new CartItemResource($item))->toArray($request),
                $this->resource->items,
            ),
            'subtotal' => $this->resource->subtotal->jsonSerialize(),
            'discount' => $this->resource->discount->jsonSerialize(),
            'tax' => $this->resource->tax->jsonSerialize(),
            'shipping_fee' => $this->resource->shippingFee->jsonSerialize(),
            'total' => $this->resource->total->jsonSerialize(),
            'applied_coupon' => $this->resource->appliedCoupon !== null
                ? [
                    'code' => $this->resource->appliedCoupon->code,
                    'type' => $this->resource->appliedCoupon->type->value,
                    'value' => $this->resource->appliedCoupon->value,
                    'discount_amount' => $this->resource->appliedCoupon->discountAmount->jsonSerialize(),
                ]
                : null,
        ];
    }
}

<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Http\Resources;

use DukkanStack\Modules\Cart\DTOs\CartItemDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read CartItemDTO $resource
 */
class CartItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'sku' => $this->resource->sku,
            'product_id' => $this->resource->productId,
            'product_name' => $this->resource->productName,
            'product_slug' => $this->resource->productSlug,
            'variant_name' => $this->resource->variantName,
            'quantity' => $this->resource->quantity,
            'unit_price' => $this->resource->unitPrice->jsonSerialize(),
            'line_total' => $this->resource->lineTotal->jsonSerialize(),
            'in_stock' => $this->resource->inStock,
            'available_quantity' => $this->resource->availableQuantity,
        ];
    }
}

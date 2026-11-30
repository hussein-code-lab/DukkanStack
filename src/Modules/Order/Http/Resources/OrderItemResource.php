<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Http\Resources;

use DukkanStack\Modules\Order\DTOs\OrderItemDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read OrderItemDTO $resource
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'sku' => $this->resource->sku,
            'product_name' => $this->resource->productName,
            'variant_name' => $this->resource->variantName,
            'quantity' => $this->resource->quantity,
            'unit_price' => $this->resource->unitPrice->jsonSerialize(),
            'total_price' => $this->resource->totalPrice->jsonSerialize(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Http\Resources;

use DukkanStack\Modules\Catalog\DTOs\CatalogVariantData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read CatalogVariantData $resource
 */
class ProductVariantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'sku' => $this->resource->sku,
            'name' => $this->resource->name,
            'price' => $this->resource->price->jsonSerialize(),
            'attributes' => $this->resource->attributes,
            'in_stock' => $this->resource->stock->inStock,
            'available_quantity' => $this->resource->stock->availableQuantity,
        ];
    }
}

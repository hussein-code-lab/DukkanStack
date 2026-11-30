<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Http\Resources;

use DukkanStack\Modules\Catalog\DTOs\CatalogProductData;
use DukkanStack\Modules\Catalog\DTOs\CatalogVariantData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read CatalogProductData $resource
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $inStock = false;
        foreach ($this->resource->variants as $variant) {
            if ($variant->stock->inStock) {
                $inStock = true;
                break;
            }
        }

        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'description' => $this->resource->description,
            'image_url' => $this->resource->imageUrl,
            'in_stock' => $inStock,
            'category' => $this->resource->category->toArray(),
            'variants' => array_map(
                static fn (CatalogVariantData $variant): array => (new ProductVariantResource($variant))->toArray($request),
                $this->resource->variants,
            ),
        ];
    }
}

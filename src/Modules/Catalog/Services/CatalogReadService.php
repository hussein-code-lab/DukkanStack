<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Services;

use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Catalog\DTOs\ProductVariantDTO;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;

final readonly class CatalogReadService implements CatalogReadContract
{
    public function findVariantBySku(string $sku): ?ProductVariantDTO
    {
        $variant = ProductVariant::query()
            ->with('product')
            ->where('sku', $sku)
            ->first();

        if ($variant === null || $variant->product === null) {
            return null;
        }

        return $this->mapVariantToDTO($variant, $variant->product);
    }

    /**
     * @param  list<string>  $skus
     * @return array<string, ProductVariantDTO>
     */
    public function getVariantsBySkus(array $skus): array
    {
        if ($skus === []) {
            return [];
        }

        $uniqueSkus = array_values(array_unique($skus));

        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('sku', $uniqueSkus)
            ->get();

        $results = [];

        foreach ($variants as $variant) {
            if ($variant->product !== null) {
                $results[$variant->sku] = $this->mapVariantToDTO($variant, $variant->product);
            }
        }

        return $results;
    }

    private function mapVariantToDTO(ProductVariant $variant, Product $product): ProductVariantDTO
    {
        return new ProductVariantDTO(
            id: $variant->id,
            productId: $product->id,
            sku: $variant->sku,
            productName: $product->name,
            productSlug: $product->slug,
            variantName: $variant->name,
            price: $variant->price(),
            isProductActive: $product->is_active,
            attributes: $variant->variantAttributes(),
        );
    }
}

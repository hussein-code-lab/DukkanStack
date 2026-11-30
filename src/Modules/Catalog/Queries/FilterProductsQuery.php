<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Queries;

use Closure;
use DukkanStack\Modules\Catalog\DTOs\CatalogCategoryData;
use DukkanStack\Modules\Catalog\DTOs\CatalogProductData;
use DukkanStack\Modules\Catalog\DTOs\CatalogVariantData;
use DukkanStack\Modules\Catalog\DTOs\PaginatedCatalogProductsDTO;
use DukkanStack\Modules\Catalog\DTOs\ProductFilterDTO;
use DukkanStack\Modules\Catalog\Models\Category;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Catalog\Support\CatalogCacheManager;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;
use Illuminate\Database\Eloquent\Builder;

final readonly class FilterProductsQuery
{
    public function __construct(
        private InventoryContract $inventory,
        private CatalogCacheManager $cacheManager,
    ) {}

    public function execute(ProductFilterDTO $filters): PaginatedCatalogProductsDTO
    {
        $cachedPayload = $this->cacheManager->remember(
            key: 'products:list:'.$filters->cacheKeySignature(),
            callback: fn (): array => $this->queryAndBuild($filters)->toArray(),
        );

        return PaginatedCatalogProductsDTO::fromArray($cachedPayload);
    }

    private function queryAndBuild(ProductFilterDTO $filters): PaginatedCatalogProductsDTO
    {
        $productQuery = Product::query()->active();

        if ($filters->categorySlug !== null && $filters->categorySlug !== '') {
            $category = Category::query()
                ->where('slug', $filters->categorySlug)
                ->first(['id']);

            if ($category === null) {
                return $this->emptyPage($filters);
            }

            /** @var list<int> $childIds */
            $childIds = Category::query()
                ->where('parent_id', $category->id)
                ->pluck('id')
                ->all();

            $productQuery->whereIn('category_id', [$category->id, ...$childIds]);
        }

        if ($filters->search !== null && trim($filters->search) !== '') {
            $escaped = addcslashes(trim($filters->search), '%_\\');
            $likeTerm = "%{$escaped}%";

            $productQuery->where(static function (Builder $query) use ($likeTerm): void {
                $query->where('name', 'like', $likeTerm)
                    ->orWhere('description', 'like', $likeTerm)
                    ->orWhereHas('variants', static function (Builder $variantQuery) use ($likeTerm): void {
                        $variantQuery->where('sku', 'like', $likeTerm)
                            ->orWhere('name', 'like', $likeTerm);
                    });
            });
        }

        $applyPriceFilter = $this->variantPriceConstraint($filters);
        $hasPriceFilter = $filters->minPrice !== null || $filters->maxPrice !== null;

        if ($filters->inStock === null) {
            if ($hasPriceFilter) {
                $productQuery->whereHas('variants', $applyPriceFilter);
            }
        } else {
            $candidateVariantsQuery = ProductVariant::query()
                ->whereIn('product_id', (clone $productQuery)->select('products.id'));
            $applyPriceFilter($candidateVariantsQuery);

            /** @var list<string> $candidateSkus */
            $candidateSkus = $candidateVariantsQuery->pluck('sku')->all();

            if ($candidateSkus === []) {
                return $this->emptyPage($filters);
            }

            $inStockSkus = $this->inventory->filterSkusByAvailability($candidateSkus, inStock: true);

            if ($filters->inStock === true) {
                if ($inStockSkus === []) {
                    return $this->emptyPage($filters);
                }

                $productQuery->whereHas('variants', static function (Builder $variantQuery) use ($applyPriceFilter, $inStockSkus): void {
                    $applyPriceFilter($variantQuery);
                    $variantQuery->whereIn('sku', $inStockSkus);
                });
            } else {
                if ($hasPriceFilter) {
                    $productQuery->whereHas('variants', $applyPriceFilter);
                } else {
                    $productQuery->whereHas('variants');
                }

                if ($inStockSkus !== []) {
                    $productQuery->whereDoesntHave('variants', static function (Builder $variantQuery) use ($applyPriceFilter, $inStockSkus): void {
                        $applyPriceFilter($variantQuery);
                        $variantQuery->whereIn('sku', $inStockSkus);
                    });
                }
            }
        }

        $paginator = $productQuery
            ->with([
                'category',
                'variants' => static fn ($query) => $query->orderBy('price_amount')->orderBy('id'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                perPage: $filters->perPage,
                page: $filters->page,
            );

        /** @var list<Product> $products */
        $products = $paginator->items();

        $pageSkus = [];
        foreach ($products as $product) {
            foreach ($product->variants as $variant) {
                $pageSkus[] = $variant->sku;
            }
        }

        $stockStatuses = $this->inventory->getStockStatuses($pageSkus);

        $mappedProducts = [];
        foreach ($products as $product) {
            $category = $product->category;
            if ($category === null) {
                continue;
            }

            $mappedVariants = [];
            foreach ($product->variants as $variant) {
                $mappedVariants[] = new CatalogVariantData(
                    id: $variant->id,
                    sku: $variant->sku,
                    name: $variant->name,
                    price: $variant->price(),
                    attributes: $variant->variantAttributes(),
                    stock: $stockStatuses[$variant->sku] ?? StockStatusDTO::untracked($variant->sku),
                );
            }

            $mappedProducts[] = new CatalogProductData(
                id: $product->id,
                name: $product->name,
                slug: $product->slug,
                description: $product->description,
                imageUrl: $product->image_url,
                category: new CatalogCategoryData(
                    id: $category->id,
                    name: $category->name,
                    slug: $category->slug,
                    parentId: $category->parent_id,
                ),
                variants: $mappedVariants,
            );
        }

        return new PaginatedCatalogProductsDTO(
            items: $mappedProducts,
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    /**
     * @return Closure(Builder<ProductVariant>): void
     */
    private function variantPriceConstraint(ProductFilterDTO $filters): Closure
    {
        return static function (Builder $variantQuery) use ($filters): void {
            if ($filters->minPrice !== null) {
                $variantQuery->where('price_amount', '>=', $filters->minPrice);
            }

            if ($filters->maxPrice !== null) {
                $variantQuery->where('price_amount', '<=', $filters->maxPrice);
            }
        };
    }

    private function emptyPage(ProductFilterDTO $filters): PaginatedCatalogProductsDTO
    {
        return new PaginatedCatalogProductsDTO(
            items: [],
            total: 0,
            perPage: $filters->perPage,
            currentPage: $filters->page,
            lastPage: 1,
        );
    }
}

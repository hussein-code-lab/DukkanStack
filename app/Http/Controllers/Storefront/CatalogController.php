<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StorefrontFilterProductsRequest;
use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Catalog\Queries\FilterProductsQuery;
use DukkanStack\Modules\Catalog\Queries\GetProductBySlugQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CatalogController extends Controller
{
    public function index(
        StorefrontFilterProductsRequest $request,
        CatalogReadContract $catalog,
        FilterProductsQuery $query,
    ): View {
        $filters = $request->toDTO(perPage: 12);
        $result = $query->execute($filters);

        $paginator = new LengthAwarePaginator(
            items: $result->items,
            total: $result->total,
            perPage: $result->perPage,
            currentPage: $result->currentPage,
            options: [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        return view('storefront.catalog.index', [
            'products' => $paginator,
            'categories' => $catalog->getCategories(),
            'filters' => $filters,
        ]);
    }

    public function show(string $slug, GetProductBySlugQuery $query): View
    {
        $product = $query->execute($slug);

        if ($product === null) {
            throw new NotFoundHttpException('Product not found.');
        }

        return view('storefront.catalog.show', [
            'product' => $product,
        ]);
    }
}

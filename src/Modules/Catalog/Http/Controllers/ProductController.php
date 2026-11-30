<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use DukkanStack\Modules\Catalog\Http\Requests\FilterProductsRequest;
use DukkanStack\Modules\Catalog\Http\Resources\ProductResource;
use DukkanStack\Modules\Catalog\Queries\FilterProductsQuery;
use DukkanStack\Modules\Catalog\Queries\GetProductBySlugQuery;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProductController extends Controller
{
    public function index(FilterProductsRequest $request, FilterProductsQuery $query): AnonymousResourceCollection
    {
        $result = $query->execute($request->toDTO());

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

        return ProductResource::collection($paginator);
    }

    public function show(string $slug, GetProductBySlugQuery $query): ProductResource
    {
        $product = $query->execute($slug);

        if ($product === null) {
            throw new NotFoundHttpException('Product not found.');
        }

        return new ProductResource($product);
    }
}

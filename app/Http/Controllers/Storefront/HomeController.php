<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Catalog\DTOs\ProductFilterDTO;
use DukkanStack\Modules\Catalog\Queries\FilterProductsQuery;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(CatalogReadContract $catalog, FilterProductsQuery $filterProducts): View
    {
        $featured = $filterProducts->execute(new ProductFilterDTO(perPage: 8, page: 1));
        $categories = $catalog->getCategories();

        return view('storefront.home', [
            'featuredProducts' => $featured->items,
            'categories' => $categories,
        ]);
    }
}

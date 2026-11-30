<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartItemNotFoundException extends DomainException implements ShouldntReport
{
    public function __construct(string $sku)
    {
        parent::__construct(sprintf('Cart item with SKU [%s] was not found in the cart.', $sku));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 404);
    }
}

<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartNotFoundException extends DomainException implements ShouldntReport
{
    public function __construct(string $cartId)
    {
        parent::__construct(sprintf('Cart [%s] was not found.', $cartId));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 404);
    }
}

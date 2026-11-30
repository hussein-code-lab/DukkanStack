<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmptyCartCheckoutException extends DomainException implements ShouldntReport
{
    public function __construct(string $cartId)
    {
        parent::__construct(sprintf('Cannot place an order for empty cart [%s].', $cartId));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 422);
    }
}

<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderNotFoundException extends DomainException implements ShouldntReport
{
    public function __construct(string $orderId)
    {
        parent::__construct(sprintf('Order [%s] was not found.', $orderId));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 404);
    }
}

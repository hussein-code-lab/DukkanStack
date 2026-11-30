<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DuplicateShipmentException extends DomainException implements ShouldntReport
{
    public function __construct(string $orderId)
    {
        parent::__construct(sprintf('A shipment has already been created for order [%s].', $orderId));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 422);
    }
}

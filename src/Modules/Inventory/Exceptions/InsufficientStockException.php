<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InsufficientStockException extends DomainException implements ShouldntReport
{
    public function __construct(
        public readonly string $sku,
        public readonly int $requestedQuantity,
        public readonly int $availableQuantity,
    ) {
        parent::__construct(sprintf(
            'Insufficient stock for SKU [%s]: requested %d, available %d.',
            $this->sku,
            $this->requestedQuantity,
            $this->availableQuantity,
        ));
    }

    /**
     * @return array{sku: string, requested_quantity: int, available_quantity: int}
     */
    public function context(): array
    {
        return [
            'sku' => $this->sku,
            'requested_quantity' => $this->requestedQuantity,
            'available_quantity' => $this->availableQuantity,
        ];
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            ...$this->context(),
        ], 422);
    }
}

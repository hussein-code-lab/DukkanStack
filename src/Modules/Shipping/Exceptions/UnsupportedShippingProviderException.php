<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnsupportedShippingProviderException extends DomainException implements ShouldntReport
{
    public function __construct(
        public readonly string $provider,
    ) {
        parent::__construct(sprintf('Shipping provider [%s] is not supported.', $this->provider));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'provider' => $this->provider,
        ], 422);
    }
}

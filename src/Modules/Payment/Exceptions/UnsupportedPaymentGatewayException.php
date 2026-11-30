<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnsupportedPaymentGatewayException extends DomainException implements ShouldntReport
{
    public function __construct(
        public readonly string $gateway,
    ) {
        parent::__construct(sprintf('Payment gateway [%s] is not supported.', $this->gateway));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'gateway' => $this->gateway,
        ], 422);
    }
}

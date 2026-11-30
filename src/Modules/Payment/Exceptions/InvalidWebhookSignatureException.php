<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidWebhookSignatureException extends DomainException implements ShouldntReport
{
    public function __construct(string $gateway)
    {
        parent::__construct(sprintf('Invalid webhook signature for gateway [%s].', $gateway));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 401);
    }
}

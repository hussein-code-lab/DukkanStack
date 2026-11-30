<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentNotFoundException extends DomainException implements ShouldntReport
{
    public function __construct(string $reference)
    {
        parent::__construct(sprintf('Payment [%s] was not found.', $reference));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 404);
    }
}

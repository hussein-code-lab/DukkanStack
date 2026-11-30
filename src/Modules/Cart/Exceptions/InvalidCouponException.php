<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidCouponException extends DomainException implements ShouldntReport
{
    public function __construct(
        public readonly string $couponCode,
        string $reason,
    ) {
        parent::__construct($reason);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'coupon_code' => $this->couponCode,
        ], 422);
    }
}

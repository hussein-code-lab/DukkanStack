<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderAccessDeniedException extends DomainException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct('You are not authorized to access this order.');
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 403);
    }
}

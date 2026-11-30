<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Exceptions;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartIdentityRequiredException extends DomainException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct('Cart identity is required. Authenticate or provide a valid X-Cart-Token header.');
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 422);
    }
}

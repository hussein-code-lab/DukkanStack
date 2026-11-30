<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Exceptions;

use DomainException;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidOrderStateTransitionException extends DomainException implements ShouldntReport
{
    public function __construct(
        public readonly OrderStatus $fromStatus,
        public readonly OrderStatus $toStatus,
    ) {
        parent::__construct(sprintf(
            'Cannot transition order from [%s] to [%s].',
            $this->fromStatus->value,
            $this->toStatus->value,
        ));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'from_status' => $this->fromStatus->value,
            'to_status' => $this->toStatus->value,
        ], 422);
    }
}

<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Events;

use DukkanStack\Modules\Payment\DTOs\PaymentDTO;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class PaymentSucceeded implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public PaymentDTO $payment,
    ) {}
}

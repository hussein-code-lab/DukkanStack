<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Factories;

use DukkanStack\Modules\Payment\Contracts\PaymentGatewayInterface;
use DukkanStack\Modules\Payment\Exceptions\UnsupportedPaymentGatewayException;
use Illuminate\Contracts\Container\Container;

final readonly class PaymentGatewayFactory
{
    /**
     * @param  array<string, class-string<PaymentGatewayInterface>>  $gateways
     */
    public function __construct(
        private Container $container,
        private array $gateways = [],
    ) {}

    public function make(string $gateway): PaymentGatewayInterface
    {
        $normalized = strtolower(trim($gateway));
        $strategyClass = $this->gateways[$normalized] ?? null;

        if ($strategyClass === null) {
            throw new UnsupportedPaymentGatewayException($normalized);
        }

        /** @var PaymentGatewayInterface $resolved */
        $resolved = $this->container->make($strategyClass);

        return $resolved;
    }
}

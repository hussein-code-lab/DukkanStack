<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Providers;

use DukkanStack\Modules\Payment\Contracts\PaymentContract;
use DukkanStack\Modules\Payment\Contracts\PaymentGatewayInterface;
use DukkanStack\Modules\Payment\Events\PaymentSucceeded;
use DukkanStack\Modules\Payment\Factories\PaymentGatewayFactory;
use DukkanStack\Modules\Payment\Listeners\SendPaymentReceiptNotification;
use DukkanStack\Modules\Payment\Services\PaymentService;
use DukkanStack\Modules\Payment\Strategies\FawaterakGatewayStrategy;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/payment.php', 'payment');

        $this->app->bind(FawaterakGatewayStrategy::class, static function (): FawaterakGatewayStrategy {
            $baseUrl = config('services.fawaterak.base_url', 'https://app.fawaterk.com/pay');
            $secret = config('services.fawaterak.webhook_secret', 'dukkanstack-fawaterak-secret');

            return new FawaterakGatewayStrategy(
                baseUrl: is_string($baseUrl) && $baseUrl !== '' ? $baseUrl : 'https://app.fawaterk.com/pay',
                webhookSecret: is_string($secret) ? $secret : '',
            );
        });

        $this->app->bind(PaymentGatewayFactory::class, static function (Container $container): PaymentGatewayFactory {
            $configuredGateways = config('payment.gateways', []);

            /** @var array<string, class-string<PaymentGatewayInterface>> $gateways */
            $gateways = is_array($configuredGateways) ? $configuredGateways : [];

            return new PaymentGatewayFactory($container, $gateways);
        });

        $this->app->bind(PaymentContract::class, PaymentService::class);
    }

    public function boot(): void
    {
        Event::listen(PaymentSucceeded::class, SendPaymentReceiptNotification::class);
    }
}

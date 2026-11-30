<?php

declare(strict_types=1);

use DukkanStack\Modules\Payment\DTOs\PaymentRequestDTO;
use DukkanStack\Modules\Payment\Exceptions\UnsupportedPaymentGatewayException;
use DukkanStack\Modules\Payment\Factories\PaymentGatewayFactory;
use DukkanStack\Modules\Payment\Strategies\CashOnDeliveryStrategy;
use DukkanStack\Modules\Payment\Strategies\FawaterakGatewayStrategy;
use DukkanStack\Shared\ValueObjects\Money;
use Illuminate\Container\Container;

test('resolves registered payment gateway strategies via PaymentGatewayFactory and rejects unknown gateways', function (): void {
    $container = new Container;
    $container->bind(
        FawaterakGatewayStrategy::class,
        static fn (): FawaterakGatewayStrategy => new FawaterakGatewayStrategy('https://app.fawaterk.com/pay', 'test-secret'),
    );

    $factory = new PaymentGatewayFactory($container, [
        'cod' => CashOnDeliveryStrategy::class,
        'fawaterak' => FawaterakGatewayStrategy::class,
    ]);

    expect($factory->make('cod'))->toBeInstanceOf(CashOnDeliveryStrategy::class)
        ->and($factory->make('FAWATERAK'))->toBeInstanceOf(FawaterakGatewayStrategy::class)
        ->and(fn () => $factory->make('stripe'))->toThrow(UnsupportedPaymentGatewayException::class);
});

test('initiates COD and Fawaterak payments with expected redirect and fulfillment flags', function (): void {
    $request = new PaymentRequestDTO(
        orderId: '0195f000-0000-7000-8000-000000000001',
        orderNumber: 'ORD-2026-ABCDEF12',
        amount: new Money(125000, 'EGP'),
        customerEmail: 'buyer@example.com',
        customerPhone: '+201099998888',
    );

    $codInit = (new CashOnDeliveryStrategy)->initiatePayment($request);
    expect($codInit->gateway)->toBe('cod')
        ->and($codInit->providerReference)->toStartWith('COD-ORD-2026-ABCDEF12-')
        ->and($codInit->checkoutUrl)->toBeNull()
        ->and($codInit->requiresRedirect)->toBeFalse()
        ->and($codInit->markOrderReadyForProcessing)->toBeTrue()
        ->and((new CashOnDeliveryStrategy)->verifyWebhookSignature(['event_id' => 'evt_1'], 'any'))->toBeFalse();

    $fawaterak = new FawaterakGatewayStrategy('https://app.fawaterk.com/pay/', 'secret-key-123');
    $fawInit = $fawaterak->initiatePayment($request);

    expect($fawInit->gateway)->toBe('fawaterak')
        ->and($fawInit->providerReference)->toStartWith('FAW-')
        ->and($fawInit->checkoutUrl)->toBe('https://app.fawaterk.com/pay/'.$fawInit->providerReference)
        ->and($fawInit->requiresRedirect)->toBeTrue()
        ->and($fawInit->markOrderReadyForProcessing)->toBeFalse();
});

test('verifies Fawaterak HMAC-SHA256 webhook signatures regardless of JSON key order and rejects tampering', function (): void {
    $strategy = new FawaterakGatewayStrategy('https://app.fawaterk.com/pay', 'top-secret-hmac-key');

    $payloadA = [
        'status' => 'paid',
        'provider_reference' => 'FAW-XYZ123',
        'event_id' => 'evt_9001',
        'meta' => ['b' => 2, 'a' => 1],
    ];

    $reorderedPayloadB = [
        'event_id' => 'evt_9001',
        'meta' => ['a' => 1, 'b' => 2],
        'provider_reference' => 'FAW-XYZ123',
        'status' => 'paid',
    ];

    $signature = $strategy->signPayload($payloadA);

    expect($strategy->verifyWebhookSignature($payloadA, $signature))->toBeTrue()
        ->and($strategy->verifyWebhookSignature($reorderedPayloadB, $signature))->toBeTrue()
        ->and($strategy->verifyWebhookSignature(['event_id' => 'evt_9001', 'status' => 'paid', 'provider_reference' => 'FAW-TAMPERED'], $signature))->toBeFalse()
        ->and($strategy->verifyWebhookSignature($payloadA, 'invalid-signature'))->toBeFalse()
        ->and($strategy->verifyWebhookSignature($payloadA, ''))->toBeFalse();
});

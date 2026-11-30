<?php

declare(strict_types=1);

use DukkanStack\Modules\Shipping\DTOs\ShipmentRequestDTO;
use DukkanStack\Modules\Shipping\Enums\ShipmentStatus;
use DukkanStack\Modules\Shipping\Exceptions\UnsupportedShippingProviderException;
use DukkanStack\Modules\Shipping\Factories\ShippingProviderFactory;
use DukkanStack\Modules\Shipping\Strategies\AramexShippingStrategy;
use DukkanStack\Modules\Shipping\Strategies\BostaShippingStrategy;
use Illuminate\Container\Container;

test('resolves Bosta and Aramex shipping strategies via ShippingProviderFactory and rejects unsupported providers', function (): void {
    $factory = new ShippingProviderFactory(new Container, [
        'bosta' => BostaShippingStrategy::class,
        'aramex' => AramexShippingStrategy::class,
    ]);

    $request = new ShipmentRequestDTO(
        shipmentId: '0195f000-0000-7000-8000-000000000099',
        orderId: '0195f000-0000-7000-8000-000000000001',
        orderNumber: 'ORD-2026-SHIP0001',
        customerEmail: 'customer@example.com',
        customerPhone: '+201011112222',
        recipientAddress: [
            'recipient_name' => 'Nour Ali',
            'line1' => '90th Street, New Cairo',
            'city' => 'New Cairo',
            'governorate' => 'Cairo',
            'country' => 'EG',
        ],
    );

    $bostaShipment = $factory->make('bosta')->createShipment($request);
    $aramexShipment = $factory->make('ARAMEX')->createShipment($request);

    expect($bostaShipment->provider)->toBe('bosta')
        ->and($bostaShipment->trackingNumber)->toStartWith('BOSTA-EG-')
        ->and($bostaShipment->status)->toBe(ShipmentStatus::LabelCreated)
        ->and($aramexShipment->provider)->toBe('aramex')
        ->and($aramexShipment->trackingNumber)->toStartWith('ARAMEX-EG-')
        ->and($aramexShipment->status)->toBe(ShipmentStatus::LabelCreated)
        ->and(fn () => $factory->make('dhl'))->toThrow(UnsupportedShippingProviderException::class);
});

<?php

declare(strict_types=1);

use DukkanStack\Shared\ValueObjects\Money;

test('creates money with default EGP currency and minor unit amount', function (): void {
    $money = new Money(10050);

    expect($money->amount)->toBe(10050)
        ->and($money->currency)->toBe('EGP')
        ->and($money->isZero())->toBeFalse();
});

test('creates zero money instance via named constructor', function (): void {
    $zero = Money::zero('USD');

    expect($zero->amount)->toBe(0)
        ->and($zero->currency)->toBe('USD')
        ->and($zero->isZero())->toBeTrue();
});

test('rejects negative minor unit amounts on construction', function (): void {
    new Money(-1, 'EGP');
})->throws(InvalidArgumentException::class, 'Money amount cannot be negative.');

test('rejects invalid ISO-4217 currency codes', function (string $invalidCurrency): void {
    new Money(100, $invalidCurrency);
})->with([
    'empty' => [''],
    'lowercase' => ['egp'],
    'mixed case' => ['Egp'],
    'too short' => ['EG'],
    'too long' => ['EGPP'],
    'numeric' => ['123'],
    'alphanumeric' => ['EG1'],
])->throws(InvalidArgumentException::class);

test('adds two money values of the same currency immutably', function (): void {
    $base = new Money(15000, 'EGP');
    $shipping = new Money(5000, 'EGP');

    $total = $base->add($shipping);

    expect($total->amount)->toBe(20000)
        ->and($total->currency)->toBe('EGP')
        ->and($base->amount)->toBe(15000)
        ->and($shipping->amount)->toBe(5000)
        ->and($total)->not->toBe($base);
});

test('throws exception when adding money with mismatched currencies', function (): void {
    $egp = new Money(1000, 'EGP');
    $usd = new Money(1000, 'USD');

    $egp->add($usd);
})->throws(InvalidArgumentException::class, 'Currency mismatch');

test('throws overflow exception when addition exceeds PHP_INT_MAX', function (): void {
    $max = new Money(PHP_INT_MAX, 'EGP');

    $max->add(new Money(1, 'EGP'));
})->throws(OverflowException::class);

test('subtracts smaller or equal money values immutably', function (): void {
    $subtotal = new Money(25000, 'EGP');
    $discount = new Money(5000, 'EGP');

    $discounted = $subtotal->subtract($discount);
    $zeroed = $discounted->subtract(new Money(20000, 'EGP'));

    expect($discounted->amount)->toBe(20000)
        ->and($zeroed->amount)->toBe(0)
        ->and($zeroed->isZero())->toBeTrue()
        ->and($subtotal->amount)->toBe(25000);
});

test('throws exception when subtracting a larger money value', function (): void {
    $price = new Money(5000, 'EGP');
    $excessiveDiscount = new Money(5001, 'EGP');

    $price->subtract($excessiveDiscount);
})->throws(InvalidArgumentException::class, 'negative balance');

test('throws exception when subtracting money with mismatched currencies', function (): void {
    $egp = new Money(5000, 'EGP');
    $sar = new Money(1000, 'SAR');

    $egp->subtract($sar);
})->throws(InvalidArgumentException::class, 'Currency mismatch');

test('multiplies money immutably using half-up rounding', function (): void {
    $unitPrice = new Money(105, 'EGP');

    $doubled = $unitPrice->multiply(2);
    $zeroed = $unitPrice->multiply(0);
    $halfUpRounded = $unitPrice->multiply(0.5); // 52.5 -> 53
    $vatAmount = (new Money(10000, 'EGP'))->multiply(0.14);

    expect($doubled->amount)->toBe(210)
        ->and($zeroed->amount)->toBe(0)
        ->and($halfUpRounded->amount)->toBe(53)
        ->and($vatAmount->amount)->toBe(1400)
        ->and($unitPrice->amount)->toBe(105);
});

test('rejects negative and non-finite multipliers', function (int|float $invalidMultiplier): void {
    $money = new Money(1000, 'EGP');

    $money->multiply($invalidMultiplier);
})->with([
    'negative int' => [-1],
    'negative float' => [-0.01],
    'NaN' => [NAN],
    'positive infinity' => [INF],
    'negative infinity' => [-INF],
])->throws(InvalidArgumentException::class);

test('throws overflow exception when multiplication exceeds PHP_INT_MAX', function (): void {
    $large = new Money(intdiv(PHP_INT_MAX, 2) + 10, 'EGP');

    $large->multiply(2);
})->throws(OverflowException::class);

test('compares equality strictly by amount and currency', function (): void {
    $a = new Money(10050, 'EGP');
    $b = new Money(10050, 'EGP');
    $differentAmount = new Money(10051, 'EGP');
    $differentCurrency = new Money(10050, 'USD');

    expect($a->equals($b))->toBeTrue()
        ->and($a->equals($differentAmount))->toBeFalse()
        ->and($a->equals($differentCurrency))->toBeFalse();
});

test('formats minor units into readable currency strings without precision loss', function (int $amount, string $currency, string $expected): void {
    $money = new Money($amount, $currency);

    expect($money->format())->toBe($expected)
        ->and((string) $money)->toBe($expected);
})->with([
    'zero' => [0, 'EGP', '0.00 EGP'],
    'single digit piasters' => [5, 'EGP', '0.05 EGP'],
    'sub-pound piasters' => [99, 'EGP', '0.99 EGP'],
    'standard price' => [10050, 'EGP', '100.50 EGP'],
    'thousands separator' => [123456, 'EGP', '1,234.56 EGP'],
    'millions in USD' => [987654321, 'USD', '9,876,543.21 USD'],
]);

test('serializes cleanly to JSON with amount, currency, and formatted representation', function (): void {
    $money = new Money(25999, 'EGP');

    expect($money->jsonSerialize())->toBe([
        'amount' => 25999,
        'currency' => 'EGP',
        'formatted' => '259.99 EGP',
    ]);
});

test('formats localized currency symbols cleanly for Arabic and English UI contexts', function (): void {
    $egp = new Money(123456, 'EGP');
    $usd = new Money(123456, 'USD');

    expect($egp->formatLocalized('ar'))->toBe('1,234.56 ج.م')
        ->and($egp->formatLocalized('en'))->toBe('1,234.56 EGP')
        ->and($usd->formatLocalized('ar'))->toBe('1,234.56 USD');
});

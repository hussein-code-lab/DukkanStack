<?php

declare(strict_types=1);

arch('strict types are enforced across App and DukkanStack')
    ->expect(['App', 'DukkanStack'])
    ->toUseStrictTypes();

arch('debugging helpers are never left in codebase')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('shared kernel never depends on domain modules')
    ->expect('DukkanStack\Shared')
    ->not->toUse('DukkanStack\Modules');

$modules = [
    'Identity',
    'Catalog',
    'Inventory',
    'Cart',
    'Order',
    'Payment',
    'Shipping',
];

foreach ($modules as $module) {
    $otherModuleModelNamespaces = array_values(array_map(
        static fn (string $other): string => "DukkanStack\\Modules\\{$other}\\Models",
        array_filter($modules, static fn (string $other): bool => $other !== $module),
    ));

    arch("{$module} module does not directly import Eloquent models from other modules")
        ->expect("DukkanStack\\Modules\\{$module}")
        ->not->toUse($otherModuleModelNamespaces);
}

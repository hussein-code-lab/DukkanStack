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

$allModelNamespaces = [
    'App\Models',
    ...array_map(
        static fn (string $module): string => "DukkanStack\\Modules\\{$module}\\Models",
        $modules,
    ),
];

$allInternalActionNamespaces = array_map(
    static fn (string $module): string => "DukkanStack\\Modules\\{$module}\\Actions",
    $modules,
);

arch('Filament admin layer never bypasses contracts to call internal module write actions')
    ->expect('App\Filament')
    ->not->toUse([
        'DukkanStack\Modules\Identity\Actions',
        'DukkanStack\Modules\Inventory\Actions',
        'DukkanStack\Modules\Order\Actions',
        'DukkanStack\Modules\Shipping\Actions',
        'DukkanStack\Modules\Payment\Actions',
        'DukkanStack\Modules\Cart\Actions',
    ]);

arch('Storefront web controllers and support services never import Eloquent models, DB facade, or internal module actions')
    ->expect(['App\Http\Controllers\Storefront', 'App\Support'])
    ->not->toUse([
        ...$allModelNamespaces,
        ...$allInternalActionNamespaces,
        'Illuminate\Database\Eloquent\Model',
        'Illuminate\Support\Facades\DB',
    ]);

foreach ($modules as $module) {
    $otherModuleModelNamespaces = array_values(array_map(
        static fn (string $other): string => "DukkanStack\\Modules\\{$other}\\Models",
        array_filter($modules, static fn (string $other): bool => $other !== $module),
    ));

    arch("{$module} module does not directly import Eloquent models from other modules")
        ->expect("DukkanStack\\Modules\\{$module}")
        ->not->toUse($otherModuleModelNamespaces);

    arch("{$module} controllers stay ultra-thin and never import Eloquent models or DB facade")
        ->expect("DukkanStack\\Modules\\{$module}\\Http\\Controllers")
        ->not->toUse([
            ...$allModelNamespaces,
            'Illuminate\Database\Eloquent\Model',
            'Illuminate\Support\Facades\DB',
        ]);
}

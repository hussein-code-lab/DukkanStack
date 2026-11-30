@props([
    'title' => null,
])
@php
    $currentLocale = app()->getLocale();
    $isRtl = str_starts_with($currentLocale, 'ar');
    $resolvedTitle = $title ?? __('storefront.meta.default_title');
@endphp
<!DOCTYPE html>
<html lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $resolvedTitle }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-stone-50 text-stone-900 font-sans antialiased selection:bg-amber-500 selection:text-white">
    <x-storefront.navbar
        :categories="$navCategories ?? []"
        :cart="$navCart ?? null"
        :is-admin="$isAdminUser ?? false"
    />

    <x-storefront.toast />

    @if (isset($navCart))
        <x-storefront.cart-drawer :cart="$navCart" />
    @endif

    <main class="grow">
        {{ $slot }}
    </main>

    <footer class="border-t border-stone-200 bg-white mt-20">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 md:grid-cols-4">
                <div class="md:col-span-2 flex flex-col gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-stone-900 text-amber-400 font-semibold text-lg">D</span>
                        <span class="text-lg font-semibold tracking-tight text-stone-900">DukkanStack</span>
                    </div>
                    <p class="max-w-md text-sm text-stone-600 leading-relaxed">
                        {{ __('storefront.footer.tagline') }}
                    </p>
                </div>

                <div class="flex flex-col gap-2.5 text-sm">
                    <p class="font-semibold text-stone-900">{{ __('storefront.footer.storefront_heading') }}</p>
                    <a href="{{ route('storefront.home') }}" class="text-stone-600 hover:text-stone-900 transition">{{ __('storefront.nav.home') }}</a>
                    <a href="{{ route('storefront.products.index') }}" class="text-stone-600 hover:text-stone-900 transition">{{ __('storefront.footer.all_products') }}</a>
                    <a href="{{ route('storefront.cart.show') }}" class="text-stone-600 hover:text-stone-900 transition">{{ __('storefront.footer.shopping_bag') }}</a>
                </div>

                <div class="flex flex-col gap-2.5 text-sm">
                    <p class="font-semibold text-stone-900">{{ __('storefront.footer.dev_heading') }}</p>
                    <a href="/admin" class="text-stone-600 hover:text-stone-900 transition">{{ __('storefront.footer.admin_panel') }}</a>
                    <a href="/docs/api" class="text-stone-600 hover:text-stone-900 transition">{{ __('storefront.footer.openapi_docs') }}</a>
                    <span class="text-xs text-stone-400 mt-1">
                        {{ __('storefront.footer.coupons_label') }}
                        <code class="rounded bg-stone-100 px-1.5 py-0.5 text-stone-700" dir="ltr">WELCOME10</code>
                        <code class="rounded bg-stone-100 px-1.5 py-0.5 text-stone-700" dir="ltr">SAVE50</code>
                    </span>
                </div>
            </div>

            <div class="mt-10 border-t border-stone-100 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-stone-500">
                <p>&copy; {{ date('Y') }} {{ __('storefront.footer.copyright') }}</p>
                <p>{{ __('storefront.footer.free_shipping_note') }}</p>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>

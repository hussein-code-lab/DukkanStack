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
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink font-sans antialiased selection:bg-brand selection:text-white">
    <x-storefront.navbar
        :categories="$navCategories ?? []"
        :cart="$navCart ?? null"
        :is-admin="$isAdminUser ?? false"
        :is-authenticated="$isAuthenticated ?? false"
        :customer-profile="$customerProfile ?? null"
    />

    <x-storefront.toast />

    @if (isset($navCart))
        <x-storefront.cart-drawer :cart="$navCart" />
    @endif

    <main class="grow">
        {{ $slot }}
    </main>

    <footer class="border-t border-hairline bg-surface mt-24">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                <div class="lg:col-span-5 flex flex-col gap-4">
                    <a href="{{ route('storefront.home') }}" class="inline-flex items-center gap-3 w-fit">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand text-white shadow-xs">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                        </span>
                        <span class="text-xl font-extrabold tracking-tight text-ink">DukkanStack</span>
                    </a>

                    <p class="max-w-md text-sm text-ink-muted leading-relaxed">
                        {{ __('storefront.footer.tagline') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-hairline bg-surface-subtle px-2.5 py-1 text-[11px] font-semibold text-ink-muted">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                            {{ __('storefront.footer.trust_payments') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-hairline bg-surface-subtle px-2.5 py-1 text-[11px] font-semibold text-ink-muted">
                            <span class="h-1.5 w-1.5 rounded-full bg-accent-warm"></span>
                            {{ __('storefront.footer.trust_shipping') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-hairline bg-surface-subtle px-2.5 py-1 text-[11px] font-semibold text-ink-muted tabular-nums">
                            {{ __('storefront.footer.trust_vat') }}
                        </span>
                    </div>
                </div>

                <div class="lg:col-span-3 flex flex-col gap-3 text-sm">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink">{{ __('storefront.footer.storefront_heading') }}</p>
                    <a href="{{ route('storefront.home') }}" class="text-ink-muted hover:text-brand transition w-fit">{{ __('storefront.nav.home') }}</a>
                    <a href="{{ route('storefront.products.index') }}" class="text-ink-muted hover:text-brand transition w-fit">{{ __('storefront.footer.all_products') }}</a>
                    <a href="{{ route('storefront.cart.show') }}" class="text-ink-muted hover:text-brand transition w-fit">{{ __('storefront.footer.shopping_bag') }}</a>
                </div>

                <div class="lg:col-span-4 flex flex-col gap-3 text-sm">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink">{{ __('storefront.footer.dev_heading') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="/admin" class="inline-flex items-center gap-1.5 rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2 text-xs font-semibold text-ink hover:border-brand hover:text-brand transition">
                            <span>{{ __('storefront.footer.admin_panel') }}</span>
                            <span class="rtl:rotate-180">&rarr;</span>
                        </a>
                        <a href="/docs/api" class="inline-flex items-center gap-1.5 rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2 text-xs font-semibold text-ink hover:border-brand hover:text-brand transition">
                            <span>{{ __('storefront.footer.openapi_docs') }}</span>
                            <span class="rtl:rotate-180">&rarr;</span>
                        </a>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                        <span>{{ __('storefront.footer.coupons_label') }}</span>
                        <code class="rounded-md border border-accent-border bg-accent-tint px-2 py-0.5 font-mono font-semibold text-accent tabular-nums" dir="ltr">WELCOME10</code>
                        <code class="rounded-md border border-accent-border bg-accent-tint px-2 py-0.5 font-mono font-semibold text-accent tabular-nums" dir="ltr">SAVE50</code>
                    </div>
                </div>
            </div>

            <div class="mt-12 border-t border-hairline pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-ink-muted tabular-nums">
                <p>&copy; {{ date('Y') }} {{ __('storefront.footer.copyright') }}</p>
                <p class="font-medium text-ink">{{ __('storefront.footer.free_shipping_note') }}</p>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>

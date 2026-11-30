@props([
    'categories' => [],
    'cart' => null,
    'isAdmin' => false,
    'isAuthenticated' => false,
    'customerProfile' => null,
])
@php
    $rootCategories = array_values(array_filter(
        $categories,
        static fn ($category): bool => $category->parentId === null,
    ));
    $itemCount = $cart?->totalQuantity ?? 0;
    $currentLocale = app()->getLocale();
    $targetLocale = str_starts_with($currentLocale, 'ar') ? 'en' : 'ar';
    $targetLocaleLabel = $targetLocale === 'ar'
        ? __('storefront.nav.switch_to_ar')
        : __('storefront.nav.switch_to_en');
    $customerInitial = $customerProfile !== null && $customerProfile->name !== ''
        ? mb_strtoupper(mb_substr($customerProfile->name, 0, 1))
        : 'U';
@endphp

<header
    x-data="{
        mobileOpen: false,
        lookupOpen: false,
        accountOpen: false,
        copiedCode: null,
        copyPromo(code) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code);
            }
            this.copiedCode = code;
            setTimeout(() => {
                if (this.copiedCode === code) this.copiedCode = null;
            }, 2000);
        }
    }"
    x-on:keydown.escape.window="lookupOpen = false; mobileOpen = false; accountOpen = false"
    class="sticky top-0 z-40 border-b border-hairline bg-surface/92 backdrop-blur-md"
>
    {{-- Interactive Top Announcement Bar --}}
    <div class="bg-brand text-white text-xs">
        <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="hidden md:inline font-medium text-white/80">{{ __('storefront.topbar.promo_lead') }}</span>

                <button
                    type="button"
                    x-on:click="copyPromo('WELCOME10')"
                    class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-white hover:bg-white/20 transition cursor-pointer tabular-nums"
                    title="{{ __('storefront.topbar.copy_code') }}"
                >
                    <span class="font-mono tracking-wide text-amber-300" dir="ltr">WELCOME10</span>
                    <span class="text-white/75" x-show="copiedCode !== 'WELCOME10'" dir="ltr">-10%</span>
                    <span x-cloak x-show="copiedCode === 'WELCOME10'" class="text-emerald-300 font-bold">{{ __('storefront.topbar.copied') }}</span>
                </button>

                <button
                    type="button"
                    x-on:click="copyPromo('SAVE50')"
                    class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-white hover:bg-white/20 transition cursor-pointer tabular-nums"
                    title="{{ __('storefront.topbar.copy_code') }}"
                >
                    <span class="font-mono tracking-wide text-amber-300" dir="ltr">SAVE50</span>
                    <span class="text-white/75" x-show="copiedCode !== 'SAVE50'" dir="ltr">-50</span>
                    <span x-cloak x-show="copiedCode === 'SAVE50'" class="text-emerald-300 font-bold">{{ __('storefront.topbar.copied') }}</span>
                </button>

                <span class="hidden lg:inline text-white/80 tabular-nums">&bull; {{ __('storefront.topbar.free_shipping_pill') }}</span>
            </div>

            <div class="hidden sm:flex items-center gap-4 shrink-0 text-[11px]">
                @if ($isAdmin)
                    <a href="/admin" class="text-amber-300 hover:text-amber-200 font-semibold transition">{{ __('storefront.topbar.ops_console') }}</a>
                @else
                    <a href="/admin" class="text-white/80 hover:text-white transition">{{ __('storefront.topbar.admin') }}</a>
                @endif
                <a href="/docs/api" class="text-white/80 hover:text-white transition">{{ __('storefront.topbar.api_docs') }}</a>
            </div>
        </div>
    </div>

    {{-- Main Storefront Navigation --}}
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">
            <div class="flex items-center gap-7">
                <a href="{{ route('storefront.home') }}" class="flex items-center gap-2.5 shrink-0 group">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand text-white shadow-xs group-hover:bg-brand-hover transition">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </span>
                    <span class="text-lg font-extrabold tracking-tight text-ink">DukkanStack</span>
                </a>

                <nav class="hidden lg:flex items-center gap-5 text-sm font-semibold text-ink-muted">
                    <a
                        href="{{ route('storefront.products.index') }}"
                        class="{{ request()->routeIs('storefront.products.index') && !request('category_slug') ? 'text-brand' : 'hover:text-ink' }} transition"
                    >
                        {{ __('storefront.nav.shop_all') }}
                    </a>
                    @foreach (array_slice($rootCategories, 0, 4) as $cat)
                        <a
                            href="{{ route('storefront.products.index', ['category_slug' => $cat->slug]) }}"
                            class="{{ request('category_slug') === $cat->slug ? 'text-brand' : 'hover:text-ink' }} transition inline-flex items-center gap-1"
                        >
                            <span>{{ $cat->name }}</span>
                            @if ($cat->productsCount > 0)
                                <span class="text-[11px] font-normal text-ink-faint tabular-nums">({{ $cat->productsCount }})</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="flex items-center gap-2">
                <form action="{{ route('storefront.products.index') }}" method="GET" class="hidden xl:block relative">
                    <svg class="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 h-4 w-4 text-ink-faint" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="{{ __('storefront.nav.search_placeholder') }}"
                        class="w-48 rounded-xl border border-hairline bg-surface-subtle ps-9 pe-3 py-1.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand focus:bg-surface focus:outline-none transition"
                    />
                </form>

                {{-- Quick Order Lookup Trigger --}}
                <button
                    type="button"
                    x-on:click="lookupOpen = true"
                    class="hidden md:inline-flex items-center gap-1.5 rounded-xl border border-hairline bg-surface px-3 py-2 text-xs font-semibold text-ink hover:border-brand hover:text-brand transition cursor-pointer"
                >
                    <svg class="h-4 w-4 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>{{ __('storefront.nav.track_order') }}</span>
                </button>

                {{-- Customer Auth Link or Account Dropdown --}}
                @if ($isAuthenticated && $customerProfile !== null)
                    <div class="relative" x-on:click.outside="accountOpen = false">
                        <button
                            type="button"
                            x-on:click="accountOpen = !accountOpen"
                            class="inline-flex items-center gap-2 rounded-xl border border-hairline bg-surface px-2.5 py-1.5 text-xs font-bold text-ink hover:border-brand transition cursor-pointer"
                        >
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-brand-tint text-brand font-extrabold text-[11px]">
                                {{ $customerInitial }}
                            </span>
                            <span class="hidden sm:inline max-w-24 truncate">{{ $customerProfile->name }}</span>
                            <svg class="h-3.5 w-3.5 text-ink-faint" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div
                            x-cloak
                            x-show="accountOpen"
                            x-transition
                            class="absolute end-0 mt-2 w-56 rounded-2xl border border-hairline bg-surface p-2 shadow-xl z-50 flex flex-col gap-1"
                        >
                            <div class="px-3 py-2 border-b border-hairline">
                                <p class="text-xs font-extrabold text-ink truncate">{{ $customerProfile->name }}</p>
                                <p class="text-[11px] text-ink-muted truncate" dir="ltr">{{ $customerProfile->email }}</p>
                            </div>

                            <a
                                href="{{ route('storefront.account.index') }}"
                                class="rounded-xl px-3 py-2 text-xs font-bold text-ink hover:bg-brand-tint hover:text-brand transition flex items-center justify-between"
                            >
                                <span>{{ __('storefront.account.nav_profile') }}</span>
                                <span class="rtl:rotate-180 text-ink-faint">&rarr;</span>
                            </a>

                            <a
                                href="{{ route('storefront.account.orders') }}"
                                class="rounded-xl px-3 py-2 text-xs font-bold text-ink hover:bg-brand-tint hover:text-brand transition flex items-center justify-between"
                            >
                                <span>{{ __('storefront.account.nav_orders') }}</span>
                                <span class="rtl:rotate-180 text-ink-faint">&rarr;</span>
                            </a>

                            @if ($isAdmin)
                                <a
                                    href="/admin"
                                    class="rounded-xl px-3 py-2 text-xs font-bold text-accent hover:bg-accent-tint transition flex items-center justify-between"
                                >
                                    <span>{{ __('storefront.topbar.ops_console') }}</span>
                                    <span class="rtl:rotate-180">&rarr;</span>
                                </a>
                            @endif

                            <form action="{{ route('storefront.auth.logout') }}" method="POST" class="border-t border-hairline pt-1 mt-0.5">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full text-start rounded-xl px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-50 transition cursor-pointer"
                                >
                                    {{ __('storefront.account.nav_logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a
                        href="{{ route('storefront.auth.login') }}"
                        class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-hairline bg-surface px-3 py-2 text-xs font-bold text-ink hover:border-brand hover:text-brand transition"
                    >
                        <svg class="h-4 w-4 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>{{ __('storefront.auth.sign_in_nav') }}</span>
                    </a>
                @endif

                {{-- RTL / LTR Locale Switcher --}}
                <form action="{{ route('storefront.locale.update', ['locale' => $targetLocale]) }}" method="POST">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl border border-hairline bg-surface-subtle px-3 py-2 text-xs font-bold text-ink hover:border-brand hover:bg-surface transition cursor-pointer"
                    >
                        {{ $targetLocaleLabel }}
                    </button>
                </form>

                {{-- Tactile Shopping Bag Drawer Trigger --}}
                <button
                    type="button"
                    x-on:click="$dispatch('open-cart-drawer')"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand px-3.5 py-2 text-sm font-semibold text-white shadow-2xs hover:bg-brand-hover transition cursor-pointer"
                >
                    <svg class="h-4 w-4 text-white/90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span class="hidden sm:inline">{{ __('storefront.nav.bag') }}</span>
                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-warm px-1.5 text-xs font-bold text-white tabular-nums">
                        {{ $itemCount }}
                    </span>
                </button>

                <button
                    type="button"
                    x-on:click="mobileOpen = !mobileOpen"
                    class="lg:hidden inline-flex items-center justify-center rounded-xl border border-hairline p-2 text-ink hover:bg-surface-subtle cursor-pointer"
                    aria-label="Toggle Menu"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Menu --}}
        <div x-cloak x-show="mobileOpen" x-transition class="lg:hidden border-t border-hairline py-4 flex flex-col gap-3">
            <form action="{{ route('storefront.products.index') }}" method="GET">
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="{{ __('storefront.nav.search_placeholder') }}"
                    class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2 text-sm focus:border-brand focus:bg-surface focus:outline-none"
                />
            </form>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('storefront.products.index') }}" class="rounded-lg border border-hairline bg-surface-subtle px-3 py-1.5 text-xs font-semibold text-ink">{{ __('storefront.nav.shop_all') }}</a>
                @foreach ($rootCategories as $cat)
                    <a href="{{ route('storefront.products.index', ['category_slug' => $cat->slug]) }}" class="rounded-lg border border-hairline bg-surface-subtle px-3 py-1.5 text-xs font-semibold text-ink">
                        {{ $cat->name }}
                    </a>
                @endforeach
                <button
                    type="button"
                    x-on:click="mobileOpen = false; lookupOpen = true"
                    class="rounded-lg border border-brand-border bg-brand-tint px-3 py-1.5 text-xs font-semibold text-brand cursor-pointer"
                >
                    {{ __('storefront.nav.track_order') }}
                </button>
                @if ($isAuthenticated)
                    <a href="{{ route('storefront.account.index') }}" class="rounded-lg border border-brand-border bg-brand-tint px-3 py-1.5 text-xs font-bold text-brand">
                        {{ __('storefront.account.nav_profile') }}
                    </a>
                    <a href="{{ route('storefront.account.orders') }}" class="rounded-lg border border-brand-border bg-brand-tint px-3 py-1.5 text-xs font-bold text-brand">
                        {{ __('storefront.account.nav_orders') }}
                    </a>
                @else
                    <a href="{{ route('storefront.auth.login') }}" class="rounded-lg bg-brand px-3 py-1.5 text-xs font-bold text-white">
                        {{ __('storefront.auth.sign_in_nav') }}
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Quick Order Lookup Modal --}}
    <template x-teleport="body">
        <div
            x-cloak
            x-show="lookupOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div
                x-show="lookupOpen"
                x-transition.opacity
                x-on:click="lookupOpen = false"
                class="fixed inset-0 bg-ink/50 backdrop-blur-xs"
            ></div>

            <div
                x-show="lookupOpen"
                x-transition
                class="relative z-10 w-full max-w-lg rounded-3xl border border-hairline bg-surface p-6 sm:p-7 shadow-2xl flex flex-col gap-5"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-tint px-2.5 py-0.5 text-[11px] font-bold text-brand">
                            {{ __('storefront.nav.track_order') }}
                        </span>
                        <h2 class="text-lg font-extrabold text-ink mt-1.5">{{ __('storefront.nav.lookup_title') }}</h2>
                        <p class="text-xs text-ink-muted mt-1 leading-relaxed">{{ __('storefront.nav.lookup_desc') }}</p>
                    </div>
                    <button
                        type="button"
                        x-on:click="lookupOpen = false"
                        class="rounded-xl p-1.5 text-ink-faint hover:bg-surface-subtle hover:text-ink cursor-pointer"
                        aria-label="Close"
                    >
                        &times;
                    </button>
                </div>

                <form action="{{ route('storefront.orders.lookup') }}" method="GET" class="flex flex-col sm:flex-row gap-2.5">
                    <input
                        type="text"
                        name="reference"
                        required
                        dir="ltr"
                        placeholder="{{ __('storefront.nav.lookup_placeholder') }}"
                        class="grow rounded-xl border border-hairline bg-surface-subtle px-4 py-2.5 text-sm font-mono text-ink placeholder:font-sans placeholder:text-ink-faint focus:border-brand focus:bg-surface focus:outline-none tabular-nums"
                    />
                    <button
                        type="submit"
                        class="rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-hover transition cursor-pointer shrink-0"
                    >
                        {{ __('storefront.nav.lookup_submit') }}
                    </button>
                </form>

                <div class="border-t border-hairline pt-4 flex flex-col gap-2.5">
                    <p class="text-[11px] font-semibold text-ink-muted">{{ __('storefront.nav.lookup_demo_label') }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <a
                            href="{{ route('storefront.orders.lookup', ['reference' => 'ORD-2026-GUEST0001']) }}"
                            class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-2.5 hover:border-emerald-500 transition flex flex-col gap-0.5"
                        >
                            <span class="font-mono text-[11px] font-bold text-emerald-800 tabular-nums" dir="ltr">GUEST0001</span>
                            <span class="text-[11px] text-ink-muted">Aramex (Guest)</span>
                        </a>
                        <a
                            href="{{ route('storefront.orders.lookup', ['reference' => 'ORD-2026-DEMO0001']) }}"
                            class="rounded-xl border border-accent-border bg-accent-tint/60 p-2.5 hover:border-accent transition flex flex-col gap-0.5"
                        >
                            <span class="font-mono text-[11px] font-bold text-accent tabular-nums" dir="ltr">DEMO0001</span>
                            <span class="text-[11px] text-ink-muted">{{ __('storefront.nav.demo_pending') }}</span>
                        </a>
                        <a
                            href="{{ route('storefront.orders.lookup', ['reference' => 'ORD-2026-DEMO0003']) }}"
                            class="rounded-xl border border-brand-border bg-brand-tint/60 p-2.5 hover:border-brand transition flex flex-col gap-0.5"
                        >
                            <span class="font-mono text-[11px] font-bold text-brand tabular-nums" dir="ltr">DEMO0003</span>
                            <span class="text-[11px] text-ink-muted">{{ __('storefront.nav.demo_shipped') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </template>
</header>

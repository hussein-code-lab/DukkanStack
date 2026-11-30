@props([
    'categories' => [],
    'cart' => null,
    'isAdmin' => false,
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
@endphp

<header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 border-b border-stone-200/80 bg-white/85 backdrop-blur-md">
    <div class="bg-stone-900 text-stone-200 text-xs">
        <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <p class="truncate">
                {{ __('storefront.topbar.promo') }}
            </p>
            <div class="hidden sm:flex items-center gap-4 shrink-0">
                @if ($isAdmin)
                    <a href="/admin" class="text-amber-400 hover:text-amber-300 font-medium transition">{{ __('storefront.topbar.ops_console') }}</a>
                @else
                    <a href="/admin" class="text-stone-400 hover:text-white transition">{{ __('storefront.topbar.admin') }}</a>
                @endif
                <a href="/docs/api" class="text-stone-400 hover:text-white transition">{{ __('storefront.topbar.api_docs') }}</a>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">
            <div class="flex items-center gap-7">
                <a href="{{ route('storefront.home') }}" class="flex items-center gap-2.5 shrink-0">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-stone-900 text-amber-400 font-semibold text-lg shadow-xs">D</span>
                    <span class="text-lg font-semibold tracking-tight text-stone-900">DukkanStack</span>
                </a>

                <nav class="hidden lg:flex items-center gap-6 text-sm font-medium text-stone-600">
                    <a href="{{ route('storefront.products.index') }}" class="hover:text-stone-900 transition">{{ __('storefront.nav.shop_all') }}</a>
                    @foreach (array_slice($rootCategories, 0, 5) as $cat)
                        <a href="{{ route('storefront.products.index', ['category_slug' => $cat->slug]) }}" class="hover:text-stone-900 transition">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="flex items-center gap-2.5">
                <form action="{{ route('storefront.products.index') }}" method="GET" class="hidden md:block">
                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="{{ __('storefront.nav.search_placeholder') }}"
                        class="w-56 rounded-xl border border-stone-200 bg-stone-50/80 px-3.5 py-1.5 text-sm text-stone-900 placeholder:text-stone-400 focus:border-stone-900 focus:bg-white focus:outline-none transition"
                    />
                </form>

                <form action="{{ route('storefront.locale.update', ['locale' => $targetLocale]) }}" method="POST">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs font-semibold text-stone-800 hover:border-stone-400 hover:bg-white transition cursor-pointer"
                    >
                        {{ $targetLocaleLabel }}
                    </button>
                </form>

                <button
                    type="button"
                    x-on:click="$dispatch('open-cart-drawer')"
                    class="inline-flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm font-medium text-stone-900 shadow-2xs hover:border-stone-300 hover:bg-stone-50 transition cursor-pointer"
                >
                    <span>{{ __('storefront.nav.bag') }}</span>
                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-500 px-1.5 text-xs font-semibold text-stone-950">
                        {{ $itemCount }}
                    </span>
                </button>

                <button
                    type="button"
                    x-on:click="mobileOpen = !mobileOpen"
                    class="lg:hidden inline-flex items-center justify-center rounded-xl border border-stone-200 p-2 text-stone-700 hover:bg-stone-100"
                    aria-label="Toggle Menu"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <div x-cloak x-show="mobileOpen" x-transition class="lg:hidden border-t border-stone-200 py-4 flex flex-col gap-3">
            <form action="{{ route('storefront.products.index') }}" method="GET">
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="{{ __('storefront.nav.search_placeholder') }}"
                    class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                />
            </form>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('storefront.products.index') }}" class="rounded-lg bg-stone-100 px-3 py-1.5 text-sm font-medium text-stone-800">{{ __('storefront.nav.shop_all') }}</a>
                @foreach ($rootCategories as $cat)
                    <a href="{{ route('storefront.products.index', ['category_slug' => $cat->slug]) }}" class="rounded-lg bg-stone-100 px-3 py-1.5 text-sm font-medium text-stone-800">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</header>

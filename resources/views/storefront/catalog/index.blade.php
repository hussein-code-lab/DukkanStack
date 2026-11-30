@php
    $hasActiveFilters = ($filters->search !== null && $filters->search !== '')
        || ($filters->categorySlug !== null && $filters->categorySlug !== '')
        || $filters->minPrice !== null
        || $filters->maxPrice !== null
        || $filters->inStock === true;
@endphp

<x-storefront.layout :title="__('storefront.meta.catalog_title')">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        {{-- Editorial Directory Header --}}
        <div class="border-b border-hairline pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-ink">{{ __('storefront.catalog.heading') }}</h1>
                <p class="text-sm text-ink-muted mt-1 tabular-nums">
                    {{ __('storefront.catalog.showing_count', ['count' => $products->total()]) }}
                </p>
            </div>

            @if ($hasActiveFilters)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-ink-muted">{{ __('storefront.catalog.active_filters') }}</span>
                    @if ($filters->categorySlug)
                        <span class="rounded-full border border-brand-border bg-brand-tint px-3 py-1 text-xs font-bold text-brand">
                            {{ $filters->categorySlug }}
                        </span>
                    @endif
                    @if ($filters->search)
                        <span class="rounded-full border border-hairline bg-surface px-3 py-1 text-xs font-semibold text-ink">
                            "{{ $filters->search }}"
                        </span>
                    @endif
                    @if ($filters->inStock)
                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">
                            {{ __('storefront.catalog.in_stock_only') }}
                        </span>
                    @endif
                    <a href="{{ route('storefront.products.index') }}" class="text-xs font-bold text-accent hover:underline ms-1">
                        {{ __('storefront.catalog.reset_filters') }}
                    </a>
                </div>
            @endif
        </div>

        @if ($errors->any())
            <div class="mt-6">
                <x-storefront.alert type="error">
                    <ul class="list-disc ps-5 text-xs flex flex-col gap-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-storefront.alert>
            </div>
        @endif

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
            {{-- Sticky Architectural Filter Sidebar --}}
            <aside class="lg:col-span-3">
                <form
                    action="{{ route('storefront.products.index') }}"
                    method="GET"
                    class="sticky top-24 rounded-3xl border border-hairline bg-surface p-6 flex flex-col gap-5 shadow-2xs"
                >
                    <div>
                        <label for="filter-search" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted">{{ __('storefront.catalog.search_label') }}</label>
                        <input
                            id="filter-search"
                            type="text"
                            name="search"
                            value="{{ request('search', $filters->search) }}"
                            placeholder="{{ __('storefront.catalog.search_placeholder') }}"
                            class="mt-2 w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand focus:bg-surface focus:outline-none transition"
                        />
                    </div>

                    <div>
                        <label for="filter-category" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted">{{ __('storefront.catalog.category_label') }}</label>
                        <select
                            id="filter-category"
                            name="category_slug"
                            class="mt-2 w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm font-medium text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                        >
                            <option value="">{{ __('storefront.catalog.all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected($filters->categorySlug === $category->slug)>
                                    {{ $category->parentId !== null ? '↳ ' : '' }}{{ $category->name }} ({{ $category->productsCount }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <span class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted">{{ __('storefront.catalog.price_range_label') }}</span>
                        <div class="mt-2 grid grid-cols-2 gap-2.5">
                            <input
                                type="number"
                                name="min_price"
                                min="0"
                                step="1"
                                value="{{ request('min_price', $filters->minPrice !== null ? (int) ($filters->minPrice / 100) : '') }}"
                                placeholder="{{ __('storefront.catalog.min_placeholder') }}"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3 py-2 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none tabular-nums"
                            />
                            <input
                                type="number"
                                name="max_price"
                                min="0"
                                step="1"
                                value="{{ request('max_price', $filters->maxPrice !== null ? (int) ($filters->maxPrice / 100) : '') }}"
                                placeholder="{{ __('storefront.catalog.max_placeholder') }}"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3 py-2 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none tabular-nums"
                            />
                        </div>
                    </div>

                    <label class="flex items-center justify-between gap-2.5 rounded-xl border border-hairline bg-surface-subtle/70 px-3.5 py-2.5 cursor-pointer select-none hover:border-brand/40 transition">
                        <span class="text-xs font-bold text-ink">{{ __('storefront.catalog.in_stock_only') }}</span>
                        <input
                            type="checkbox"
                            name="in_stock"
                            value="1"
                            @checked($filters->inStock === true)
                            class="h-4 w-4 rounded border-hairline-strong text-brand focus:ring-brand"
                        />
                    </label>

                    <div class="flex flex-col gap-2 pt-2 border-t border-hairline">
                        <button
                            type="submit"
                            class="w-full rounded-xl bg-brand px-4 py-2.5 text-sm font-bold text-white hover:bg-brand-hover transition cursor-pointer"
                        >
                            {{ __('storefront.catalog.apply_filters') }}
                        </button>
                        <a
                            href="{{ route('storefront.products.index') }}"
                            class="w-full text-center rounded-xl border border-hairline px-4 py-2 text-xs font-bold text-ink-muted hover:border-ink hover:text-ink transition"
                        >
                            {{ __('storefront.catalog.reset_filters') }}
                        </a>
                    </div>
                </form>
            </aside>

            {{-- Product Grid --}}
            <div class="lg:col-span-9">
                @if ($products->count() === 0)
                    <x-storefront.empty-state
                        :title="__('storefront.catalog.no_results_title')"
                        :description="__('storefront.catalog.no_results_desc')"
                        :actionLabel="__('storefront.catalog.clear_filters')"
                        :actionUrl="route('storefront.products.index')"
                    />
                @else
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($products as $product)
                            <x-storefront.product-card :product="$product" />
                        @endforeach
                    </div>

                    <div class="mt-10">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-storefront.layout>

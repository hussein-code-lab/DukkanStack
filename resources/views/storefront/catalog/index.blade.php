<x-storefront.layout :title="__('storefront.meta.catalog_title')">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="border-b border-stone-200 pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-stone-900">{{ __('storefront.catalog.heading') }}</h1>
                <p class="text-sm text-stone-500 mt-1">
                    {{ __('storefront.catalog.showing_count', ['count' => $products->total()]) }}
                </p>
            </div>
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
            <aside class="lg:col-span-3">
                <form action="{{ route('storefront.products.index') }}" method="GET" class="rounded-2xl border border-stone-200 bg-white p-5 flex flex-col gap-5 shadow-2xs">
                    <div>
                        <label for="filter-search" class="block text-xs font-semibold uppercase tracking-wider text-stone-600">{{ __('storefront.catalog.search_label') }}</label>
                        <input
                            id="filter-search"
                            type="text"
                            name="search"
                            value="{{ request('search', $filters->search) }}"
                            placeholder="{{ __('storefront.catalog.search_placeholder') }}"
                            class="mt-2 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                        />
                    </div>

                    <div>
                        <label for="filter-category" class="block text-xs font-semibold uppercase tracking-wider text-stone-600">{{ __('storefront.catalog.category_label') }}</label>
                        <select
                            id="filter-category"
                            name="category_slug"
                            class="mt-2 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                        >
                            <option value="">{{ __('storefront.catalog.all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected($filters->categorySlug === $category->slug)>
                                    {{ $category->parentId !== null ? '— ' : '' }}{{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-stone-600">{{ __('storefront.catalog.price_range_label') }}</span>
                        <div class="mt-2 grid grid-cols-2 gap-2.5">
                            <input
                                type="number"
                                name="min_price"
                                min="0"
                                step="1"
                                value="{{ request('min_price', $filters->minPrice !== null ? (int) ($filters->minPrice / 100) : '') }}"
                                placeholder="{{ __('storefront.catalog.min_placeholder') }}"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                            <input
                                type="number"
                                name="max_price"
                                min="0"
                                step="1"
                                value="{{ request('max_price', $filters->maxPrice !== null ? (int) ($filters->maxPrice / 100) : '') }}"
                                placeholder="{{ __('storefront.catalog.max_placeholder') }}"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="in_stock"
                            value="1"
                            @checked($filters->inStock === true)
                            class="h-4 w-4 rounded border-stone-300 text-stone-900 focus:ring-stone-900"
                        />
                        <span class="text-sm font-medium text-stone-700">{{ __('storefront.catalog.in_stock_only') }}</span>
                    </label>

                    <div class="flex flex-col gap-2 pt-2 border-t border-stone-100">
                        <button
                            type="submit"
                            class="w-full rounded-xl bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-800 transition cursor-pointer"
                        >
                            {{ __('storefront.catalog.apply_filters') }}
                        </button>
                        <a
                            href="{{ route('storefront.products.index') }}"
                            class="w-full text-center rounded-xl border border-stone-200 px-4 py-2 text-xs font-medium text-stone-600 hover:bg-stone-50 transition"
                        >
                            {{ __('storefront.catalog.reset_filters') }}
                        </a>
                    </div>
                </form>
            </aside>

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

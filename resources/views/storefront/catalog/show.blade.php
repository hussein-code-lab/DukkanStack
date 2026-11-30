@php
    $variantPayloads = array_map(
        static fn ($variant): array => [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'name' => $variant->name,
            'priceFormatted' => $variant->price->formatLocalized(),
            'attributes' => $variant->attributes,
            'inStock' => $variant->stock->inStock,
            'isLowStock' => $variant->stock->isLowStock,
            'availableQuantity' => $variant->stock->availableQuantity,
            'inStockBadge' => __('storefront.catalog.in_stock_available', ['count' => $variant->stock->availableQuantity]),
            'lowStockBadge' => __('storefront.catalog.low_stock_left', ['count' => $variant->stock->availableQuantity]),
        ],
        $product->variants,
    );
@endphp

<x-storefront.layout :title="$product->name . ' — DukkanStack'">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <nav class="text-xs text-stone-500 flex items-center gap-2 mb-6">
            <a href="{{ route('storefront.home') }}" class="hover:text-stone-900">{{ __('storefront.nav.home') }}</a>
            <span>/</span>
            <a href="{{ route('storefront.products.index', ['category_slug' => $product->category->slug]) }}" class="hover:text-stone-900">
                {{ $product->category->name }}
            </a>
            <span>/</span>
            <span class="text-stone-900 font-medium truncate">{{ $product->name }}</span>
        </nav>

        <div
            x-data="{
                variants: @js($variantPayloads),
                selectedIndex: 0,
                quantity: 1,
                imgFailed: false,
                get activeVariant() {
                    return this.variants[this.selectedIndex] ?? null;
                },
                selectVariant(index) {
                    this.selectedIndex = index;
                    if (this.activeVariant && this.quantity > Math.max(1, this.activeVariant.availableQuantity)) {
                        this.quantity = Math.max(1, this.activeVariant.availableQuantity);
                    }
                }
            }"
            class="grid grid-cols-1 gap-10 lg:grid-cols-12"
        >
            <div class="lg:col-span-6">
                <div class="relative aspect-square overflow-hidden rounded-3xl border border-stone-200 bg-gradient-to-br from-white via-stone-50 to-amber-50/70 shadow-2xs">
                    @if ($product->imageUrl)
                        <img
                            x-show="!imgFailed"
                            x-on:error="imgFailed = true"
                            src="{{ $product->imageUrl }}"
                            alt="{{ $product->name }}"
                            class="h-full w-full object-cover object-center"
                        />
                    @endif

                    <div
                        x-cloak
                        x-show="{{ $product->imageUrl ? 'imgFailed' : 'true' }}"
                        class="h-full w-full p-8 flex flex-col items-center justify-center text-center"
                    >
                        <p class="text-2xl sm:text-3xl font-semibold tracking-tight text-stone-900">{{ $product->name }}</p>
                        <template x-if="activeVariant">
                            <p class="mt-2 text-sm font-medium text-stone-500" x-text="activeVariant.name"></p>
                        </template>
                    </div>

                    <div class="absolute inset-x-5 top-5 flex items-center justify-between gap-2">
                        <span class="rounded-xl bg-stone-900/90 backdrop-blur-xs px-3 py-1 text-xs font-semibold text-amber-400">
                            {{ $product->category->name }}
                        </span>
                        <template x-if="activeVariant">
                            <span class="rounded-lg bg-white/90 backdrop-blur-xs px-2.5 py-1 font-mono text-xs text-stone-700 shadow-2xs" dir="ltr" x-text="'SKU: ' + activeVariant.sku"></span>
                        </template>
                    </div>

                    <div class="absolute inset-x-5 bottom-5 flex flex-wrap gap-2">
                        <template x-if="activeVariant">
                            <template x-for="(value, key) in activeVariant.attributes" :key="key">
                                <span class="rounded-lg border border-stone-200/80 bg-white/95 backdrop-blur-xs px-2.5 py-1 text-xs text-stone-800 shadow-2xs">
                                    <span class="font-semibold capitalize" x-text="key + ': '"></span>
                                    <span x-text="value"></span>
                                </span>
                            </template>
                        </template>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 flex flex-col gap-6">
                <div class="flex flex-col gap-2">
                    <h1 class="text-3xl font-semibold tracking-tight text-stone-900">{{ $product->name }}</h1>

                    @if ($product->description)
                        <p class="text-sm text-stone-600 leading-relaxed mt-1">{{ $product->description }}</p>
                    @endif
                </div>

                @if ($variantPayloads === [])
                    <x-storefront.alert type="warning">
                        {{ __('storefront.catalog.no_variants_warning') }}
                    </x-storefront.alert>
                @else
                    <div class="rounded-2xl border border-stone-200 bg-white p-6 flex flex-col gap-6 shadow-2xs">
                        <div class="flex items-baseline justify-between gap-4 border-b border-stone-100 pb-4">
                            <div>
                                <p class="text-xs font-medium text-stone-500">{{ __('storefront.catalog.selected_price') }}</p>
                                <p class="text-2xl font-semibold text-stone-900 mt-0.5" x-text="activeVariant ? activeVariant.priceFormatted : ''">{{ $product->variants[0]->price->formatLocalized() }}</p>
                            </div>

                            <template x-if="activeVariant">
                                <div>
                                    <span
                                        x-show="activeVariant.inStock && !activeVariant.isLowStock"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20"
                                        x-text="activeVariant.inStockBadge"
                                    ></span>
                                    <span
                                        x-show="activeVariant.isLowStock"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-600/20"
                                        x-text="activeVariant.lowStockBadge"
                                    ></span>
                                    <span
                                        x-show="!activeVariant.inStock"
                                        class="inline-flex items-center rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 ring-1 ring-rose-600/20"
                                    >
                                        {{ __('storefront.catalog.out_of_stock') }}
                                    </span>
                                </div>
                            </template>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-2.5">
                                {{ __('storefront.catalog.choose_variant', ['count' => count($product->variants)]) }}
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($product->variants as $index => $variant)
                                    <button
                                        type="button"
                                        x-on:click="selectVariant({{ $index }})"
                                        x-bind:class="selectedIndex === {{ $index }}
                                            ? 'border-stone-900 bg-stone-900 text-white ring-2 ring-stone-900/10'
                                            : 'border-stone-200 bg-stone-50/70 text-stone-900 hover:border-stone-400'"
                                        class="rounded-xl border p-3.5 text-start transition flex flex-col gap-1 cursor-pointer"
                                    >
                                        <span class="text-sm font-semibold">{{ $variant->name }}</span>
                                        <span
                                            x-bind:class="selectedIndex === {{ $index }} ? 'text-amber-300' : 'text-stone-600'"
                                            class="text-xs font-medium"
                                        >
                                            {{ $variant->price->formatLocalized() }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <form action="{{ route('storefront.cart.items.store') }}" method="POST" class="flex flex-col gap-4 pt-2">
                            @csrf
                            <input type="hidden" name="sku" x-bind:value="activeVariant ? activeVariant.sku : '{{ $product->variants[0]->sku }}'" />

                            <div class="flex items-center gap-4">
                                <div class="w-28">
                                    <label for="qty-input" class="block text-xs font-semibold text-stone-600 mb-1">{{ __('storefront.catalog.quantity') }}</label>
                                    <input
                                        id="qty-input"
                                        type="number"
                                        name="quantity"
                                        min="1"
                                        x-model.number="quantity"
                                        x-bind:max="activeVariant && activeVariant.availableQuantity > 0 ? activeVariant.availableQuantity : 1"
                                        class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm font-semibold text-center focus:border-stone-900 focus:bg-white focus:outline-none"
                                    />
                                </div>

                                <div class="grow pt-5">
                                    <button
                                        type="submit"
                                        x-bind:disabled="!activeVariant || !activeVariant.inStock"
                                        class="w-full rounded-xl bg-stone-900 px-6 py-3 text-sm font-semibold text-white shadow-xs hover:bg-stone-800 disabled:cursor-not-allowed disabled:bg-stone-300 transition cursor-pointer"
                                    >
                                        <span x-show="activeVariant && activeVariant.inStock">{{ __('storefront.catalog.add_to_bag') }}</span>
                                        <span x-cloak x-show="!activeVariant || !activeVariant.inStock">{{ __('storefront.catalog.currently_unavailable') }}</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-4 text-xs text-stone-600">
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <p class="font-semibold text-stone-900">{{ __('storefront.catalog.lock_title') }}</p>
                        <p class="mt-1">{{ __('storefront.catalog.lock_desc') }}</p>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <p class="font-semibold text-stone-900">{{ __('storefront.catalog.courier_title') }}</p>
                        <p class="mt-1">{{ __('storefront.catalog.courier_desc') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-storefront.layout>

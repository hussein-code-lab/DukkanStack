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
        {{-- Breadcrumb Trail --}}
        <nav class="text-xs font-medium text-ink-muted flex items-center gap-2 mb-7">
            <a href="{{ route('storefront.home') }}" class="hover:text-brand transition">{{ __('storefront.nav.home') }}</a>
            <span class="text-ink-faint">/</span>
            <a href="{{ route('storefront.products.index') }}" class="hover:text-brand transition">{{ __('storefront.nav.shop_all') }}</a>
            <span class="text-ink-faint">/</span>
            <a href="{{ route('storefront.products.index', ['category_slug' => $product->category->slug]) }}" class="hover:text-brand transition">
                {{ $product->category->name }}
            </a>
            <span class="text-ink-faint">/</span>
            <span class="text-ink font-bold truncate">{{ $product->name }}</span>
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
                },
                decrementQty() {
                    if (this.quantity > 1) this.quantity--;
                },
                incrementQty() {
                    const maxQty = this.activeVariant && this.activeVariant.availableQuantity > 0
                        ? this.activeVariant.availableQuantity
                        : 1;
                    if (this.quantity < maxQty) this.quantity++;
                }
            }"
            class="grid grid-cols-1 gap-10 lg:grid-cols-12"
        >
            {{-- Framed Gallery Well --}}
            <div class="lg:col-span-6">
                <div class="sticky top-24 relative aspect-square overflow-hidden rounded-3xl border border-hairline bg-surface shadow-xs">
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
                        class="h-full w-full p-8 flex flex-col items-center justify-center text-center bg-gradient-to-br from-surface-subtle via-surface to-brand-tint/60"
                    >
                        <p class="text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">{{ $product->name }}</p>
                        <template x-if="activeVariant">
                            <p class="mt-2 text-sm font-semibold text-ink-muted" x-text="activeVariant.name"></p>
                        </template>
                    </div>

                    <div class="absolute inset-x-5 top-5 flex items-center justify-between gap-2">
                        <span class="rounded-xl bg-brand/95 backdrop-blur-xs px-3.5 py-1.5 text-xs font-bold text-white shadow-xs">
                            {{ $product->category->name }}
                        </span>
                        <template x-if="activeVariant">
                            <span class="rounded-lg border border-hairline bg-surface/92 backdrop-blur-xs px-3 py-1 font-mono text-xs font-bold text-ink shadow-2xs tabular-nums" dir="ltr" x-text="'SKU: ' + activeVariant.sku"></span>
                        </template>
                    </div>

                    <div class="absolute inset-x-5 bottom-5 flex flex-wrap gap-2">
                        <template x-if="activeVariant">
                            <template x-for="(value, key) in activeVariant.attributes" :key="key">
                                <span class="rounded-xl border border-hairline bg-surface/95 backdrop-blur-xs px-3 py-1 text-xs text-ink shadow-2xs">
                                    <span class="font-bold text-ink-muted" x-text="key + ': '"></span>
                                    <span class="font-bold text-ink" x-text="value"></span>
                                </span>
                            </template>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Tactile Buy Box & Variant Selector --}}
            <div class="lg:col-span-6 flex flex-col gap-6">
                <div class="flex flex-col gap-2.5">
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-ink leading-tight">{{ $product->name }}</h1>

                    @if ($product->description)
                        <p class="text-sm sm:text-base text-ink-muted leading-relaxed">{{ $product->description }}</p>
                    @endif
                </div>

                @if ($variantPayloads === [])
                    <x-storefront.alert type="warning">
                        {{ __('storefront.catalog.no_variants_warning') }}
                    </x-storefront.alert>
                @else
                    <div class="rounded-3xl border border-hairline bg-surface p-6 sm:p-7 flex flex-col gap-6 shadow-xs">
                        {{-- Price & Live Stock Urgency Badge --}}
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline pb-5">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">{{ __('storefront.catalog.selected_price') }}</p>
                                <p class="text-3xl font-extrabold text-ink mt-1 tabular-nums" x-text="activeVariant ? activeVariant.priceFormatted : ''">{{ $product->variants[0]->price->formatLocalized() }}</p>
                            </div>

                            <template x-if="activeVariant">
                                <div>
                                    <span
                                        x-show="activeVariant.inStock && !activeVariant.isLowStock"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-emerald-800 ring-1 ring-emerald-600/20 tabular-nums"
                                    >
                                        <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                        <span x-text="activeVariant.inStockBadge"></span>
                                    </span>
                                    <span
                                        x-show="activeVariant.isLowStock"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-accent-tint px-3.5 py-1.5 text-xs font-bold text-accent ring-1 ring-accent/25 tabular-nums"
                                    >
                                        <span class="relative flex h-2 w-2">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-accent-warm opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2 w-2 bg-accent"></span>
                                        </span>
                                        <span x-text="activeVariant.lowStockBadge"></span>
                                    </span>
                                    <span
                                        x-show="!activeVariant.inStock"
                                        class="inline-flex items-center rounded-full bg-rose-50 px-3.5 py-1.5 text-xs font-bold text-rose-800 ring-1 ring-rose-600/20"
                                    >
                                        {{ __('storefront.catalog.out_of_stock') }}
                                    </span>
                                </div>
                            </template>
                        </div>

                        {{-- Tactile Variant Option Cards --}}
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted mb-3 tabular-nums">
                                {{ __('storefront.catalog.choose_variant', ['count' => count($product->variants)]) }}
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($product->variants as $index => $variant)
                                    <button
                                        type="button"
                                        x-on:click="selectVariant({{ $index }})"
                                        x-bind:class="selectedIndex === {{ $index }}
                                            ? 'border-brand bg-brand-tint/60 ring-2 ring-brand/20'
                                            : 'border-hairline bg-surface-subtle/60 hover:border-brand/40 hover:bg-surface'"
                                        class="rounded-2xl border p-4 text-start transition flex flex-col justify-between gap-2 cursor-pointer"
                                    >
                                        <div class="flex items-start justify-between gap-2 w-full">
                                            <span class="text-sm font-bold text-ink">{{ $variant->name }}</span>
                                            <span
                                                x-bind:class="selectedIndex === {{ $index }} ? 'bg-brand text-white border-brand' : 'border-hairline-strong bg-surface'"
                                                class="inline-flex h-4.5 w-4.5 shrink-0 items-center justify-center rounded-full border text-[10px] font-bold transition"
                                            >
                                                <span x-show="selectedIndex === {{ $index }}">&#10003;</span>
                                            </span>
                                        </div>

                                        <div class="flex items-center justify-between gap-2 w-full pt-1">
                                            <span class="text-xs font-extrabold text-brand tabular-nums">
                                                {{ $variant->price->formatLocalized() }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-ink-muted">
                                                <span class="h-1.5 w-1.5 rounded-full {{ !$variant->stock->inStock ? 'bg-rose-500' : ($variant->stock->isLowStock ? 'bg-accent-warm' : 'bg-emerald-500') }}"></span>
                                                <span class="font-mono text-[10px] tabular-nums" dir="ltr">{{ $variant->sku }}</span>
                                            </span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Quantity Stepper & Add to Bag CTA --}}
                        <form action="{{ route('storefront.cart.items.store') }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3.5 pt-1">
                            @csrf
                            <input type="hidden" name="sku" x-bind:value="activeVariant ? activeVariant.sku : '{{ $product->variants[0]->sku }}'" />

                            <div class="sm:w-36 shrink-0">
                                <label for="qty-input" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.catalog.quantity') }}</label>
                                <div class="flex items-center rounded-xl border border-hairline bg-surface-subtle overflow-hidden">
                                    <button
                                        type="button"
                                        x-on:click="decrementQty()"
                                        class="px-3 py-2.5 text-sm font-bold text-ink hover:bg-hairline/60 transition cursor-pointer"
                                        aria-label="Decrease quantity"
                                    >&minus;</button>
                                    <input
                                        id="qty-input"
                                        type="number"
                                        name="quantity"
                                        min="1"
                                        x-model.number="quantity"
                                        x-bind:max="activeVariant && activeVariant.availableQuantity > 0 ? activeVariant.availableQuantity : 1"
                                        class="w-full bg-transparent py-2.5 text-sm font-extrabold text-center text-ink focus:outline-none tabular-nums"
                                    />
                                    <button
                                        type="button"
                                        x-on:click="incrementQty()"
                                        class="px-3 py-2.5 text-sm font-bold text-ink hover:bg-hairline/60 transition cursor-pointer"
                                        aria-label="Increase quantity"
                                    >&plus;</button>
                                </div>
                            </div>

                            <button
                                type="submit"
                                x-bind:disabled="!activeVariant || !activeVariant.inStock"
                                class="grow rounded-xl bg-brand px-6 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-brand-hover disabled:cursor-not-allowed disabled:bg-hairline-strong disabled:text-ink-muted transition cursor-pointer"
                            >
                                <span x-show="activeVariant && activeVariant.inStock">{{ __('storefront.catalog.add_to_bag') }}</span>
                                <span x-cloak x-show="!activeVariant || !activeVariant.inStock">{{ __('storefront.catalog.currently_unavailable') }}</span>
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Trust & Policy Micro-Cards --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="rounded-2xl border border-hairline bg-surface p-4">
                        <p class="font-extrabold text-ink">{{ __('storefront.catalog.lock_title') }}</p>
                        <p class="mt-1 text-ink-muted leading-relaxed">{{ __('storefront.catalog.lock_desc') }}</p>
                    </div>
                    <div class="rounded-2xl border border-hairline bg-surface p-4">
                        <p class="font-extrabold text-ink">{{ __('storefront.catalog.courier_title') }}</p>
                        <p class="mt-1 text-ink-muted leading-relaxed">{{ __('storefront.catalog.courier_desc') }}</p>
                    </div>
                    <div class="rounded-2xl border border-hairline bg-surface p-4">
                        <p class="font-extrabold text-ink tabular-nums">{{ __('storefront.catalog.warranty_title') }}</p>
                        <p class="mt-1 text-ink-muted leading-relaxed">{{ __('storefront.catalog.warranty_desc') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-storefront.layout>

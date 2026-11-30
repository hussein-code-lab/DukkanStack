@props(['product'])
@php
    $variants = $product->variants;
    $firstVariant = $variants[0] ?? null;
    $lastVariant = $variants !== [] ? $variants[count($variants) - 1] : null;

    $hasStock = false;
    foreach ($variants as $v) {
        if ($v->stock->inStock) {
            $hasStock = true;
            break;
        }
    }

    $priceLabel = __('storefront.product_card.unavailable');
    if ($firstVariant !== null && $lastVariant !== null) {
        $priceLabel = $firstVariant->price->amount === $lastVariant->price->amount
            ? $firstVariant->price->formatLocalized()
            : __('storefront.product_card.from_price', ['price' => $firstVariant->price->formatLocalized()]);
    }
@endphp

<article
    x-data="{ imgFailed: false }"
    {{ $attributes->merge(['class' => 'group relative flex flex-col justify-between rounded-2xl border border-stone-200/90 bg-white p-4 shadow-2xs hover:border-stone-300 hover:shadow-md transition']) }}
>
    <div>
        <div class="relative aspect-4/3 w-full overflow-hidden rounded-xl bg-gradient-to-br from-stone-100 via-stone-50 to-amber-50/60 border border-stone-100">
            @if ($product->imageUrl)
                <img
                    x-show="!imgFailed"
                    x-on:error="imgFailed = true"
                    src="{{ $product->imageUrl }}"
                    alt="{{ $product->name }}"
                    loading="lazy"
                    class="h-full w-full object-cover object-center group-hover:scale-105 transition duration-300"
                />
            @endif

            <div
                x-show="{{ $product->imageUrl ? 'imgFailed' : 'true' }}"
                class="h-full w-full flex items-center justify-center p-6 text-center"
            >
                <span class="text-sm font-semibold text-stone-500">{{ $product->name }}</span>
            </div>

            <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
                <span class="rounded-lg bg-white/90 backdrop-blur-xs px-2.5 py-1 text-[11px] font-semibold text-stone-800 shadow-2xs">
                    {{ $product->category->name }}
                </span>

                @if ($hasStock)
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50/95 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 ring-1 ring-emerald-600/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ __('storefront.product_card.in_stock') }}
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-rose-50/95 px-2.5 py-0.5 text-[11px] font-semibold text-rose-800 ring-1 ring-rose-600/20">
                        {{ __('storefront.product_card.sold_out') }}
                    </span>
                @endif
            </div>

            <div class="absolute end-3 bottom-2.5">
                <span class="rounded-md bg-stone-900/75 backdrop-blur-xs px-2 py-0.5 text-[11px] font-medium text-white">
                    {{ __('storefront.product_card.variants_count', ['count' => count($variants)]) }}
                </span>
            </div>
        </div>

        <div class="mt-4 flex flex-col gap-1.5 px-1">
            <h3 class="text-base font-semibold text-stone-900 group-hover:text-amber-700 transition">
                <a href="{{ route('storefront.products.show', ['slug' => $product->slug]) }}">
                    <span class="absolute inset-0" aria-hidden="true"></span>
                    {{ $product->name }}
                </a>
            </h3>

            @if ($product->description)
                <p class="text-xs text-stone-500 line-clamp-2 leading-relaxed">
                    {{ $product->description }}
                </p>
            @endif
        </div>
    </div>

    <div class="mt-4 pt-3.5 border-t border-stone-100 px-1 flex items-center justify-between gap-2">
        <span class="text-sm font-semibold text-stone-900">{{ $priceLabel }}</span>
        <span class="text-xs font-semibold text-amber-700">
            {{ __('storefront.product_card.select_options') }}
        </span>
    </div>
</article>

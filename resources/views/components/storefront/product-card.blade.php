@props(['product'])
@php
    $variants = $product->variants;
    $firstVariant = $variants[0] ?? null;
    $lastVariant = $variants !== [] ? $variants[count($variants) - 1] : null;

    $hasStock = false;
    $hasLowStock = false;
    foreach ($variants as $v) {
        if ($v->stock->inStock) {
            $hasStock = true;
            if ($v->stock->isLowStock) {
                $hasLowStock = true;
            }
        }
    }

    $priceLabel = __('storefront.product_card.unavailable');
    if ($firstVariant !== null && $lastVariant !== null) {
        $priceLabel = $firstVariant->price->amount === $lastVariant->price->amount
            ? $firstVariant->price->formatLocalized()
            : __('storefront.product_card.from_price', ['price' => $firstVariant->price->formatLocalized()]);
    }

    $previewVariants = array_slice($variants, 0, 2);
    $extraVariantCount = max(0, count($variants) - count($previewVariants));
@endphp

<article
    x-data="{ imgFailed: false }"
    {{ $attributes->merge(['class' => 'group relative flex flex-col justify-between rounded-2xl border border-hairline bg-surface p-3.5 shadow-2xs hover:border-brand/40 hover:shadow-lg transition duration-300']) }}
>
    <div>
        {{-- 1:1 Framed Product Gallery --}}
        <div class="relative aspect-square w-full overflow-hidden rounded-xl bg-surface-subtle border border-hairline/70">
            @if ($product->imageUrl)
                <img
                    x-show="!imgFailed"
                    x-on:error="imgFailed = true"
                    src="{{ $product->imageUrl }}"
                    alt="{{ $product->name }}"
                    loading="lazy"
                    class="h-full w-full object-cover object-center group-hover:scale-105 transition duration-500 ease-out {{ !$hasStock ? 'opacity-65 grayscale-[25%]' : '' }}"
                />
            @endif

            {{-- Graceful Editorial Vector Fallback --}}
            <div
                x-show="{{ $product->imageUrl ? 'imgFailed' : 'true' }}"
                class="h-full w-full flex flex-col items-center justify-center gap-2.5 p-6 text-center bg-gradient-to-br from-surface-subtle via-surface to-brand-tint/50"
            >
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl border border-hairline bg-surface text-brand shadow-2xs">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </span>
                <span class="text-xs font-bold text-ink-muted line-clamp-2">{{ $product->name }}</span>
            </div>

            {{-- Category Pill & Urgency Stock Indicator --}}
            <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
                <span class="rounded-lg border border-hairline/80 bg-surface/92 backdrop-blur-xs px-2.5 py-1 text-[11px] font-bold text-ink shadow-2xs truncate">
                    {{ $product->category->name }}
                </span>

                @if ($hasStock && $hasLowStock)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-tint/95 px-2.5 py-0.5 text-[11px] font-bold text-accent ring-1 ring-accent/25 shrink-0">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-accent-warm opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-accent"></span>
                        </span>
                        {{ __('storefront.product_card.low_stock') }}
                    </span>
                @elseif ($hasStock)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50/95 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 ring-1 ring-emerald-600/20 shrink-0">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                        {{ __('storefront.product_card.in_stock') }}
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-ink/85 px-2.5 py-0.5 text-[11px] font-bold text-white shrink-0">
                        {{ __('storefront.product_card.sold_out') }}
                    </span>
                @endif
            </div>
        </div>

        {{-- Product Info & Variant Preview Pills --}}
        <div class="mt-4 flex flex-col gap-2 px-1">
            <h3 class="text-base font-bold text-ink group-hover:text-brand transition leading-snug line-clamp-2">
                <a href="{{ route('storefront.products.show', ['slug' => $product->slug]) }}">
                    <span class="absolute inset-0" aria-hidden="true"></span>
                    {{ $product->name }}
                </a>
            </h3>

            @if ($product->description)
                <p class="text-xs text-ink-muted line-clamp-2 leading-relaxed">
                    {{ $product->description }}
                </p>
            @endif

            @if ($previewVariants !== [])
                <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                    @foreach ($previewVariants as $pv)
                        <span class="rounded-md border border-hairline bg-surface-subtle px-2 py-0.5 text-[11px] font-medium text-ink-muted truncate max-w-36">
                            {{ $pv->name }}
                        </span>
                    @endforeach
                    @if ($extraVariantCount > 0)
                        <span class="rounded-md bg-brand-tint px-1.5 py-0.5 text-[11px] font-bold text-brand tabular-nums" dir="ltr">
                            +{{ $extraVariantCount }}
                        </span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Tabular Price & Action Indicator --}}
    <div class="mt-4 pt-3.5 border-t border-hairline px-1 flex items-center justify-between gap-2">
        <span class="text-base font-extrabold text-ink tabular-nums">{{ $priceLabel }}</span>
        <span class="inline-flex items-center gap-1 text-xs font-bold text-brand group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5 transition">
            <span>{{ __('storefront.product_card.select_options') }}</span>
            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-tint text-brand group-hover:bg-brand group-hover:text-white transition rtl:rotate-180">
                &rarr;
            </span>
        </span>
    </div>
</article>

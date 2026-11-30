@props(['cart'])
@php
    use DukkanStack\Shared\ValueObjects\Money;

    $freeShippingThresholdMinor = 100000;
    $discountedSubtotalMinor = max(0, $cart->subtotal->amount - $cart->discount->amount);
    $remainingForFreeShipping = max(0, $freeShippingThresholdMinor - $discountedSubtotalMinor);
    $remainingMoney = (new Money($remainingForFreeShipping, 'EGP'))->formatLocalized();
    $progressPercent = min(100, (int) round(($discountedSubtotalMinor / $freeShippingThresholdMinor) * 100));
@endphp

<div
    x-data="{ open: false }"
    x-on:open-cart-drawer.window="open = true"
    x-on:keydown.escape.window="open = false"
    x-cloak
>
    <div
        x-show="open"
        x-transition.opacity
        x-on:click="open = false"
        class="fixed inset-0 z-50 bg-ink/45 backdrop-blur-xs"
    ></div>

    <aside
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="ltr:translate-x-full rtl:-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="ltr:translate-x-full rtl:-translate-x-full"
        class="fixed inset-y-0 end-0 z-50 flex w-full max-w-md flex-col border-s border-hairline bg-surface shadow-2xl"
    >
        {{-- Drawer Header --}}
        <div class="flex items-center justify-between border-b border-hairline px-6 py-4 bg-surface">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-tint text-brand">
                    <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-ink">{{ __('storefront.drawer.title') }}</h2>
                    <p class="text-xs text-ink-muted tabular-nums">{{ __('storefront.drawer.items_count', ['count' => $cart->totalQuantity]) }}</p>
                </div>
            </div>
            <button
                type="button"
                x-on:click="open = false"
                class="rounded-xl p-1.5 text-ink-faint hover:bg-surface-subtle hover:text-ink cursor-pointer"
                aria-label="Close drawer"
            >
                &times;
            </button>
        </div>

        @if ($cart->items !== [])
            {{-- Free Shipping Progress Bar --}}
            <div class="border-b border-hairline bg-brand-tint/60 px-6 py-3.5">
                <div class="flex items-center justify-between gap-2 text-xs">
                    @if ($remainingForFreeShipping === 0)
                        <p class="font-bold text-brand flex items-center gap-1.5">
                            <span>&#10003;</span>
                            <span>{{ __('storefront.drawer.free_shipping_unlocked') }}</span>
                        </p>
                    @else
                        <p class="font-semibold text-ink tabular-nums">
                            {{ __('storefront.drawer.free_shipping_remaining', ['amount' => $remainingMoney]) }}
                        </p>
                    @endif
                    <span class="font-mono text-[11px] font-bold text-brand tabular-nums" dir="ltr">{{ $progressPercent }}%</span>
                </div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-hairline">
                    <div
                        class="h-full rounded-full {{ $remainingForFreeShipping === 0 ? 'bg-brand' : 'bg-accent-warm' }} transition-all duration-300"
                        style="width: {{ $progressPercent }}%"
                    ></div>
                </div>
            </div>

            {{-- Thumbnail-Enriched Line Items --}}
            <div class="grow overflow-y-auto divide-y divide-hairline px-6">
                @foreach ($cart->items as $item)
                    <div x-data="{ thumbFailed: false }" class="py-4 flex items-start gap-3.5">
                        <a
                            href="{{ route('storefront.products.show', ['slug' => $item->productSlug]) }}"
                            class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-hairline bg-surface-subtle flex items-center justify-center"
                        >
                            @if ($item->productImageUrl)
                                <img
                                    x-show="!thumbFailed"
                                    x-on:error="thumbFailed = true"
                                    src="{{ $item->productImageUrl }}"
                                    alt="{{ $item->productName }}"
                                    class="h-full w-full object-cover"
                                />
                            @endif
                            <span
                                x-show="{{ $item->productImageUrl ? 'thumbFailed' : 'true' }}"
                                class="text-[10px] font-bold text-brand px-1 text-center leading-tight"
                            >
                                Dukkan
                            </span>
                        </a>

                        <div class="grow min-w-0 flex flex-col gap-1">
                            <a href="{{ route('storefront.products.show', ['slug' => $item->productSlug]) }}" class="text-sm font-bold text-ink hover:text-brand line-clamp-1 transition">
                                {{ $item->productName }}
                            </a>
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-ink-muted">
                                <span>{{ $item->variantName }}</span>
                                <span class="rounded bg-surface-subtle border border-hairline px-1.5 py-0.2 font-mono text-[10px] text-ink-muted tabular-nums" dir="ltr">{{ $item->sku }}</span>
                            </div>
                            <p class="text-xs text-ink-muted tabular-nums">
                                {{ __('storefront.drawer.qty_label', ['qty' => $item->quantity, 'price' => $item->unitPrice->formatLocalized()]) }}
                            </p>
                        </div>

                        <p class="text-sm font-extrabold text-ink shrink-0 tabular-nums">{{ $item->lineTotal->formatLocalized() }}</p>
                    </div>
                @endforeach
            </div>

            {{-- Receipt Summary & Actions --}}
            <div class="border-t border-hairline bg-canvas px-6 py-5 flex flex-col gap-3.5">
                @if ($cart->appliedCoupon !== null)
                    <div class="flex items-center justify-between text-xs text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2 tabular-nums">
                        <span class="font-semibold">{{ __('storefront.cart.applied_coupon') }} <strong class="font-mono" dir="ltr">{{ $cart->appliedCoupon->code }}</strong></span>
                        <span class="font-bold">-{{ $cart->discount->formatLocalized() }}</span>
                    </div>
                @endif

                <div class="flex items-center justify-between text-sm">
                    <span class="text-ink-muted">{{ __('storefront.drawer.estimated_total') }}</span>
                    <span class="text-lg font-extrabold text-ink tabular-nums">{{ $cart->total->formatLocalized() }}</span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <a
                        href="{{ route('storefront.cart.show') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-hairline-strong bg-surface px-4 py-2.5 text-sm font-bold text-ink hover:border-brand hover:text-brand transition"
                    >
                        {{ __('storefront.drawer.view_bag') }}
                    </a>
                    <a
                        href="{{ route('storefront.checkout.index') }}"
                        class="inline-flex items-center justify-center rounded-xl bg-brand px-4 py-2.5 text-sm font-bold text-white hover:bg-brand-hover transition"
                    >
                        {{ __('storefront.drawer.checkout') }}
                    </a>
                </div>
            </div>
        @else
            <div class="grow flex flex-col items-center justify-center px-6 text-center gap-3">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-tint text-brand">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </span>
                <p class="text-base font-bold text-ink">{{ __('storefront.drawer.empty_title') }}</p>
                <p class="text-xs text-ink-muted max-w-xs leading-relaxed">{{ __('storefront.drawer.empty_desc') }}</p>
                <a
                    href="{{ route('storefront.products.index') }}"
                    x-on:click="open = false"
                    class="mt-2 rounded-xl bg-brand px-5 py-2.5 text-xs font-bold text-white hover:bg-brand-hover transition"
                >
                    {{ __('storefront.drawer.browse_catalog') }}
                </a>
            </div>
        @endif
    </aside>
</div>

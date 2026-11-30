@php
    use DukkanStack\Shared\ValueObjects\Money;

    $freeShippingThresholdMinor = 100000;
    $discountedSubtotalMinor = max(0, $cart->subtotal->amount - $cart->discount->amount);
    $remainingForFreeShipping = max(0, $freeShippingThresholdMinor - $discountedSubtotalMinor);
    $remainingMoney = (new Money($remainingForFreeShipping, 'EGP'))->formatLocalized();
    $progressPercent = min(100, (int) round(($discountedSubtotalMinor / $freeShippingThresholdMinor) * 100));
@endphp

<x-storefront.layout :title="__('storefront.meta.cart_title')">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="border-b border-hairline pb-6 flex items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-ink">{{ __('storefront.cart.heading') }}</h1>
                <p class="text-sm text-ink-muted mt-1 tabular-nums">{{ __('storefront.cart.subtitle', ['count' => $cart->totalQuantity]) }}</p>
            </div>
            <a href="{{ route('storefront.products.index') }}" class="text-sm font-bold text-brand hover:text-brand-hover inline-flex items-center gap-1">
                <span class="inline-block rtl:rotate-180">&larr;</span>
                <span>{{ __('storefront.cart.continue_shopping') }}</span>
            </a>
        </div>

        @if ($cart->items === [])
            <div class="mt-8">
                <x-storefront.empty-state
                    :title="__('storefront.cart.empty_title')"
                    :description="__('storefront.cart.empty_desc')"
                    :actionLabel="__('storefront.drawer.browse_catalog')"
                    :actionUrl="route('storefront.products.index')"
                />
            </div>
        @else
            {{-- Free Shipping Progress Banner --}}
            <div class="mt-6 rounded-2xl border border-brand-border bg-brand-tint/65 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3 text-xs sm:text-sm">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand text-white">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 17h8M8 17a2 2 0 11-4 0 2 2 0 014 0zm8 0a2 2 0 104 0 2 2 0 00-4 0zM3 9h11v8H4a1 1 0 01-1-1V9zm11 2h4l3 3v3h-7v-6z" />
                        </svg>
                    </span>
                    @if ($remainingForFreeShipping === 0)
                        <p class="font-bold text-brand">{{ __('storefront.drawer.free_shipping_unlocked') }}</p>
                    @else
                        <p class="font-bold text-ink tabular-nums">{{ __('storefront.drawer.free_shipping_remaining', ['amount' => $remainingMoney]) }}</p>
                    @endif
                </div>
                <div class="sm:w-64 flex items-center gap-3">
                    <div class="h-2 grow overflow-hidden rounded-full bg-hairline">
                        <div class="h-full rounded-full {{ $remainingForFreeShipping === 0 ? 'bg-brand' : 'bg-accent-warm' }} transition-all" style="width: {{ $progressPercent }}%"></div>
                    </div>
                    <span class="font-mono text-xs font-bold text-brand tabular-nums" dir="ltr">{{ $progressPercent }}%</span>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                {{-- Thumbnail-Enriched Line Items --}}
                <div class="lg:col-span-8 flex flex-col gap-4">
                    @foreach ($cart->items as $item)
                        <div x-data="{ imgFailed: false }" class="rounded-3xl border border-hairline bg-surface p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                            <div class="flex items-start gap-4">
                                <a
                                    href="{{ route('storefront.products.show', ['slug' => $item->productSlug]) }}"
                                    class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl border border-hairline bg-surface-subtle flex items-center justify-center"
                                >
                                    @if ($item->productImageUrl)
                                        <img
                                            x-show="!imgFailed"
                                            x-on:error="imgFailed = true"
                                            src="{{ $item->productImageUrl }}"
                                            alt="{{ $item->productName }}"
                                            class="h-full w-full object-cover"
                                        />
                                    @endif
                                    <span x-show="{{ $item->productImageUrl ? 'imgFailed' : 'true' }}" class="text-xs font-bold text-brand">Dukkan</span>
                                </a>

                                <div class="flex flex-col gap-1">
                                    <a href="{{ route('storefront.products.show', ['slug' => $item->productSlug]) }}" class="text-base font-extrabold text-ink hover:text-brand transition">
                                        {{ $item->productName }}
                                    </a>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                                        <span>{{ $item->variantName }}</span>
                                        <span class="rounded-md border border-hairline bg-surface-subtle px-2 py-0.5 font-mono text-[11px] font-semibold text-ink tabular-nums" dir="ltr">{{ $item->sku }}</span>
                                    </div>
                                    <p class="text-xs font-semibold text-ink-muted mt-1 tabular-nums">
                                        {{ __('storefront.cart.unit_price', ['price' => $item->unitPrice->formatLocalized()]) }}
                                        <span class="text-ink-faint">{{ __('storefront.cart.available_note', ['count' => $item->availableQuantity]) }}</span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-4 border-t sm:border-t-0 border-hairline pt-3 sm:pt-0">
                                <form action="{{ route('storefront.cart.items.update', ['sku' => $item->sku]) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="qty-{{ $item->sku }}" class="sr-only">{{ __('storefront.catalog.quantity') }}</label>
                                    <input
                                        id="qty-{{ $item->sku }}"
                                        type="number"
                                        name="quantity"
                                        min="1"
                                        max="{{ max(1, $item->availableQuantity) }}"
                                        value="{{ $item->quantity }}"
                                        class="w-20 rounded-xl border border-hairline bg-surface-subtle px-2.5 py-2 text-sm font-extrabold text-center text-ink focus:border-brand focus:bg-surface focus:outline-none tabular-nums"
                                    />
                                    <button type="submit" class="rounded-xl border border-hairline bg-surface-subtle px-3 py-2 text-xs font-bold text-ink hover:border-brand hover:text-brand transition cursor-pointer">
                                        {{ __('storefront.cart.update') }}
                                    </button>
                                </form>

                                <div class="text-end min-w-28">
                                    <p class="text-base font-extrabold text-ink tabular-nums">{{ $item->lineTotal->formatLocalized() }}</p>
                                    <form action="{{ route('storefront.cart.items.destroy', ['sku' => $item->sku]) }}" method="POST" class="mt-1">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-800 cursor-pointer">
                                            {{ __('storefront.cart.remove') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Coupon Chips & 4-Stage Pricing Pipeline Receipt --}}
                <aside class="lg:col-span-4 flex flex-col gap-5">
                    <div
                        x-data="{ couponInput: @js(old('code', $cart->appliedCoupon?->code ?? '')) }"
                        class="rounded-3xl border border-hairline bg-surface p-6 shadow-2xs flex flex-col gap-4"
                    >
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">{{ __('storefront.cart.coupon_heading') }}</h2>

                        @if ($cart->appliedCoupon !== null)
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 flex items-center justify-between text-xs tabular-nums">
                                <span class="font-bold text-emerald-900">
                                    {{ __('storefront.cart.applied_coupon') }} <span class="font-mono" dir="ltr">{{ $cart->appliedCoupon->code }}</span>
                                </span>
                                <span class="font-extrabold text-emerald-700">-{{ $cart->discount->formatLocalized() }}</span>
                            </div>
                        @endif

                        <form x-ref="couponForm" action="{{ route('storefront.cart.coupon.apply') }}" method="POST" class="flex gap-2">
                            @csrf
                            <input
                                type="text"
                                name="code"
                                x-model="couponInput"
                                placeholder="{{ __('storefront.cart.coupon_placeholder') }}"
                                dir="ltr"
                                class="grow rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2 text-sm font-mono uppercase text-ink focus:border-brand focus:bg-surface focus:outline-none tabular-nums"
                            />
                            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-xs font-bold text-white hover:bg-brand-hover transition cursor-pointer">
                                {{ __('storefront.cart.apply') }}
                            </button>
                        </form>

                        {{-- 1-Click Promo Chips --}}
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <span class="text-[11px] text-ink-muted">{{ __('storefront.cart.quick_coupons') }}</span>
                            <button
                                type="button"
                                x-on:click="couponInput = 'WELCOME10'; $nextTick(() => $refs.couponForm.submit())"
                                class="rounded-lg border border-accent-border bg-accent-tint px-2.5 py-1 font-mono text-[11px] font-bold text-accent hover:border-accent transition cursor-pointer tabular-nums"
                                dir="ltr"
                            >
                                WELCOME10 (-10%)
                            </button>
                            <button
                                type="button"
                                x-on:click="couponInput = 'SAVE50'; $nextTick(() => $refs.couponForm.submit())"
                                class="rounded-lg border border-accent-border bg-accent-tint px-2.5 py-1 font-mono text-[11px] font-bold text-accent hover:border-accent transition cursor-pointer tabular-nums"
                                dir="ltr"
                            >
                                SAVE50 (-50)
                            </button>
                        </div>
                    </div>

                    {{-- Receipt-Style 4-Stage Pricing Pipeline --}}
                    <div class="rounded-3xl border border-hairline bg-surface p-6 shadow-2xs flex flex-col gap-4">
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">{{ __('storefront.cart.pipeline_heading') }}</h2>

                        <dl class="flex flex-col gap-3 text-sm tabular-nums">
                            <div class="flex items-center justify-between text-ink-muted">
                                <dt>{{ __('storefront.cart.stage_subtotal') }}</dt>
                                <dd class="font-bold text-ink">{{ $cart->subtotal->formatLocalized() }}</dd>
                            </div>

                            <div class="flex items-center justify-between text-ink-muted">
                                <dt>{{ __('storefront.cart.stage_discount') }}</dt>
                                <dd class="font-bold {{ $cart->discount->isZero() ? 'text-ink-faint' : 'text-emerald-700' }}">
                                    -{{ $cart->discount->formatLocalized() }}
                                </dd>
                            </div>

                            <div class="flex items-center justify-between text-ink-muted">
                                <dt>{{ __('storefront.cart.stage_vat') }}</dt>
                                <dd class="font-bold text-ink">{{ $cart->tax->formatLocalized() }}</dd>
                            </div>

                            <div class="flex items-center justify-between text-ink-muted">
                                <dt>{{ __('storefront.cart.stage_shipping') }}</dt>
                                <dd class="font-bold {{ $cart->shippingFee->isZero() ? 'text-brand' : 'text-ink' }}">
                                    {{ $cart->shippingFee->isZero() ? __('storefront.cart.free') : $cart->shippingFee->formatLocalized() }}
                                </dd>
                            </div>

                            <div class="border-t border-dashed border-hairline-strong pt-4 mt-1 flex items-center justify-between">
                                <dt class="text-base font-extrabold text-ink">{{ __('storefront.cart.grand_total') }}</dt>
                                <dd class="text-xl font-extrabold text-brand">{{ $cart->total->formatLocalized() }}</dd>
                            </div>
                        </dl>

                        <a
                            href="{{ route('storefront.checkout.index') }}"
                            class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 py-3.5 text-sm font-bold text-white shadow-xs hover:bg-brand-hover transition"
                        >
                            <span>{{ __('storefront.cart.proceed_checkout') }}</span>
                            <span class="inline-block rtl:rotate-180">&rarr;</span>
                        </a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</x-storefront.layout>

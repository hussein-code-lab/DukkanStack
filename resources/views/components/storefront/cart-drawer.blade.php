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
        class="fixed inset-0 z-50 bg-stone-950/40 backdrop-blur-xs"
    ></div>

    <aside
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="ltr:translate-x-full rtl:-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="ltr:translate-x-full rtl:-translate-x-full"
        class="fixed inset-y-0 end-0 z-50 flex w-full max-w-md flex-col bg-white shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-stone-200 px-6 py-4">
            <div>
                <h2 class="text-base font-semibold text-stone-900">{{ __('storefront.drawer.title') }}</h2>
                <p class="text-xs text-stone-500">{{ __('storefront.drawer.items_count', ['count' => $cart->totalQuantity]) }}</p>
            </div>
            <button
                type="button"
                x-on:click="open = false"
                class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700 cursor-pointer"
                aria-label="Close drawer"
            >
                &times;
            </button>
        </div>

        @if ($cart->items !== [])
            <div class="bg-amber-50/70 border-b border-amber-100 px-6 py-3">
                @if ($remainingForFreeShipping === 0)
                    <p class="text-xs font-medium text-emerald-700">{{ __('storefront.drawer.free_shipping_unlocked') }}</p>
                @else
                    <p class="text-xs text-stone-700">
                        {{ __('storefront.drawer.free_shipping_remaining', ['amount' => $remainingMoney]) }}
                    </p>
                @endif
                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-stone-200">
                    <div class="h-full rounded-full bg-amber-500 transition-all" style="width: {{ $progressPercent }}%"></div>
                </div>
            </div>

            <div class="grow overflow-y-auto divide-y divide-stone-100 px-6">
                @foreach ($cart->items as $item)
                    <div class="py-4 flex items-start justify-between gap-4">
                        <div class="flex flex-col gap-1">
                            <a href="{{ route('storefront.products.show', ['slug' => $item->productSlug]) }}" class="text-sm font-medium text-stone-900 hover:text-amber-600">
                                {{ $item->productName }}
                            </a>
                            <p class="text-xs text-stone-500">{{ $item->variantName }} &bull; <span class="font-mono" dir="ltr">{{ $item->sku }}</span></p>
                            <p class="text-xs text-stone-600">
                                {{ __('storefront.drawer.qty_label', ['qty' => $item->quantity, 'price' => $item->unitPrice->formatLocalized()]) }}
                            </p>
                        </div>
                        <p class="text-sm font-semibold text-stone-900 shrink-0">{{ $item->lineTotal->formatLocalized() }}</p>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-stone-200 bg-stone-50 px-6 py-5 flex flex-col gap-3">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-stone-600">{{ __('storefront.drawer.estimated_total') }}</span>
                    <span class="text-base font-semibold text-stone-900">{{ $cart->total->formatLocalized() }}</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <a
                        href="{{ route('storefront.cart.show') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-900 hover:bg-stone-100 transition"
                    >
                        {{ __('storefront.drawer.view_bag') }}
                    </a>
                    <a
                        href="{{ route('storefront.checkout.index') }}"
                        class="inline-flex items-center justify-center rounded-xl bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-800 transition"
                    >
                        {{ __('storefront.drawer.checkout') }}
                    </a>
                </div>
            </div>
        @else
            <div class="grow flex flex-col items-center justify-center px-6 text-center gap-3">
                <p class="text-sm font-medium text-stone-900">{{ __('storefront.drawer.empty_title') }}</p>
                <p class="text-xs text-stone-500 max-w-xs">{{ __('storefront.drawer.empty_desc') }}</p>
                <a
                    href="{{ route('storefront.products.index') }}"
                    x-on:click="open = false"
                    class="mt-2 rounded-xl bg-stone-900 px-4 py-2 text-xs font-semibold text-white hover:bg-stone-800 transition"
                >
                    {{ __('storefront.drawer.browse_catalog') }}
                </a>
            </div>
        @endif
    </aside>
</div>

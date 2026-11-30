<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\DTOs\CartContextDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\Exceptions\CartItemNotFoundException;
use DukkanStack\Modules\Cart\Models\Cart;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPipeline;
use Illuminate\Support\Facades\DB;

final readonly class RemoveItemFromCartAction
{
    public function __construct(
        private ResolveCartAction $resolveCart,
        private CartPricingPipeline $pricingPipeline,
    ) {}

    public function handle(CartContextDTO $context, string $sku): CartSummaryDTO
    {
        $cart = DB::transaction(function () use ($context, $sku): Cart {
            $cart = $this->resolveCart->resolveExisting($context, lockForUpdate: true);

            if ($cart === null) {
                throw new CartItemNotFoundException($sku);
            }

            $deleted = $cart->items()
                ->where('sku', $sku)
                ->delete();

            if ($deleted === 0) {
                throw new CartItemNotFoundException($sku);
            }

            return $cart->load('items');
        });

        return $this->pricingPipeline->calculate($cart);
    }
}

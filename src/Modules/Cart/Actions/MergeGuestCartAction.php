<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\DTOs\CartContextDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\Models\Cart;
use DukkanStack\Modules\Cart\Models\CartItem;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPipeline;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use Illuminate\Support\Facades\DB;

final readonly class MergeGuestCartAction
{
    public function __construct(
        private ResolveCartAction $resolveCart,
        private CartPricingPipeline $pricingPipeline,
        private InventoryContract $inventory,
    ) {}

    public function handle(?string $guestToken, int $userId): CartSummaryDTO
    {
        $cleanToken = $guestToken !== null ? trim($guestToken) : '';

        $targetCart = DB::transaction(function () use ($cleanToken, $userId): Cart {
            if ($cleanToken === '') {
                return $this->resolveCart->resolveOrCreate(
                    new CartContextDTO(userId: $userId, guestToken: null),
                    lockForUpdate: true,
                );
            }

            $guestCart = Cart::query()
                ->where('guest_token', $cleanToken)
                ->notExpired()
                ->lockForUpdate()
                ->first();

            if ($guestCart === null) {
                return $this->resolveCart->resolveOrCreate(
                    new CartContextDTO(userId: $userId, guestToken: null),
                    lockForUpdate: true,
                );
            }

            $userCart = Cart::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($userCart === null) {
                $guestCart->user_id = $userId;
                $guestCart->guest_token = null;
                $guestCart->expires_at = null;
                $guestCart->save();

                return $guestCart;
            }

            if ($userCart->id === $guestCart->id) {
                return $userCart;
            }

            $guestCart->load('items');
            $userCart->load('items');

            /** @var list<string> $guestSkus */
            $guestSkus = [];
            foreach ($guestCart->items as $guestItem) {
                $guestSkus[] = $guestItem->sku;
            }

            if ($guestSkus !== []) {
                $stockStatuses = $this->inventory->getStockStatuses($guestSkus);

                /** @var array<string, CartItem> $existingBySku */
                $existingBySku = [];
                foreach ($userCart->items as $userItem) {
                    $existingBySku[$userItem->sku] = $userItem;
                }

                foreach ($guestCart->items as $guestItem) {
                    $available = $stockStatuses[$guestItem->sku]->availableQuantity ?? 0;

                    if ($available <= 0) {
                        continue;
                    }

                    $existing = $existingBySku[$guestItem->sku] ?? null;

                    if ($existing !== null) {
                        $existing->quantity = min($available, $existing->quantity + $guestItem->quantity);
                        $existing->save();
                    } else {
                        $userCart->items()->create([
                            'sku' => $guestItem->sku,
                            'quantity' => min($available, $guestItem->quantity),
                        ]);
                    }
                }
            }

            if ($userCart->coupon_code === null && $guestCart->coupon_code !== null) {
                $userCart->coupon_code = $guestCart->coupon_code;
                $userCart->save();
            }

            $guestCart->items()->delete();
            $guestCart->delete();

            return $userCart;
        });

        $targetCart->load('items');

        return $this->pricingPipeline->calculate($targetCart);
    }
}

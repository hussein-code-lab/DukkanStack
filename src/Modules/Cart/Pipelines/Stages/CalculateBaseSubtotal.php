<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Pipelines\Stages;

use Closure;
use DukkanStack\Modules\Cart\DTOs\CartItemDTO;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPayload;
use DukkanStack\Shared\ValueObjects\Money;

final readonly class CalculateBaseSubtotal
{
    /**
     * @param  Closure(CartPricingPayload): CartPricingPayload  $next
     */
    public function handle(CartPricingPayload $payload, Closure $next): CartPricingPayload
    {
        $subtotal = Money::zero($payload->currency);
        $items = [];
        $totalQuantity = 0;

        foreach ($payload->inputs as $input) {
            if (! $input->variant->isProductActive) {
                continue;
            }

            if ($input->variant->price->currency !== $payload->currency) {
                continue;
            }

            $unitPrice = $input->variant->price;
            $lineTotal = $unitPrice->multiply($input->quantity);
            $subtotal = $subtotal->add($lineTotal);
            $totalQuantity += $input->quantity;

            $items[] = new CartItemDTO(
                sku: $input->sku,
                productId: $input->variant->productId,
                productName: $input->variant->productName,
                productSlug: $input->variant->productSlug,
                variantName: $input->variant->variantName,
                quantity: $input->quantity,
                unitPrice: $unitPrice,
                lineTotal: $lineTotal,
                inStock: $input->stock->inStock,
                availableQuantity: $input->stock->availableQuantity,
                productImageUrl: $input->variant->productImageUrl,
            );
        }

        $payload->items = $items;
        $payload->totalQuantity = $totalQuantity;
        $payload->subtotal = $subtotal;

        return $next($payload);
    }
}

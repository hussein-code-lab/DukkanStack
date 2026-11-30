<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use DukkanStack\Modules\Catalog\DTOs\ProductFilterDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorefrontFilterProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('in_stock')) {
            $raw = $this->input('in_stock');

            if (is_string($raw)) {
                $normalized = match (strtolower(trim($raw))) {
                    'true', '1', 'on' => true,
                    'false', '0' => false,
                    '' => null,
                    default => $raw,
                };
                $this->merge(['in_stock' => $normalized]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_slug' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when($this->filled('min_price'), ['gte:min_price']),
            ],
            'search' => ['nullable', 'string', 'max:200'],
            'in_stock' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDTO(int $perPage = 12): ProductFilterDTO
    {
        /** @var array{
         *     category_slug?: string|null,
         *     min_price?: float|int|numeric-string|null,
         *     max_price?: float|int|numeric-string|null,
         *     search?: string|null,
         *     in_stock?: bool|int|numeric-string|null,
         *     page?: int|numeric-string|null
         * } $validated
         */
        $validated = $this->validated();

        $minPriceMinor = isset($validated['min_price'])
            ? (int) round(((float) $validated['min_price']) * 100, 0, PHP_ROUND_HALF_UP)
            : null;

        $maxPriceMinor = isset($validated['max_price'])
            ? (int) round(((float) $validated['max_price']) * 100, 0, PHP_ROUND_HALF_UP)
            : null;

        return new ProductFilterDTO(
            categorySlug: isset($validated['category_slug']) && trim($validated['category_slug']) !== ''
                ? trim($validated['category_slug'])
                : null,
            minPrice: $minPriceMinor,
            maxPrice: $maxPriceMinor,
            search: isset($validated['search']) && trim($validated['search']) !== ''
                ? trim($validated['search'])
                : null,
            inStock: array_key_exists('in_stock', $validated) && $validated['in_stock'] !== null
                ? (bool) $validated['in_stock']
                : null,
            perPage: $perPage,
            page: isset($validated['page']) ? max(1, (int) $validated['page']) : 1,
        );
    }
}

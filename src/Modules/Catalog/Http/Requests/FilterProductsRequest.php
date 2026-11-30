<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Http\Requests;

use DukkanStack\Modules\Catalog\DTOs\ProductFilterDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('in_stock')) {
            $rawInStock = $this->input('in_stock');

            if (is_string($rawInStock)) {
                $normalized = match (strtolower(trim($rawInStock))) {
                    'true', '1' => true,
                    'false', '0' => false,
                    default => $rawInStock,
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
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => [
                'nullable',
                'integer',
                'min:0',
                Rule::when($this->filled('min_price'), ['gte:min_price']),
            ],
            'search' => ['nullable', 'string', 'max:200'],
            'in_stock' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDTO(): ProductFilterDTO
    {
        /** @var array{
         *     category_slug?: string|null,
         *     min_price?: int|numeric-string|null,
         *     max_price?: int|numeric-string|null,
         *     search?: string|null,
         *     in_stock?: bool|int|numeric-string|null,
         *     per_page?: int|numeric-string|null,
         *     page?: int|numeric-string|null
         * } $validated
         */
        $validated = $this->validated();

        return new ProductFilterDTO(
            categorySlug: isset($validated['category_slug']) && $validated['category_slug'] !== ''
                ? $validated['category_slug']
                : null,
            minPrice: isset($validated['min_price']) ? (int) $validated['min_price'] : null,
            maxPrice: isset($validated['max_price']) ? (int) $validated['max_price'] : null,
            search: isset($validated['search']) && trim($validated['search']) !== ''
                ? trim($validated['search'])
                : null,
            inStock: array_key_exists('in_stock', $validated) && $validated['in_stock'] !== null
                ? (bool) $validated['in_stock']
                : null,
            perPage: isset($validated['per_page']) ? (int) $validated['per_page'] : 15,
            page: isset($validated['page']) ? (int) $validated['page'] : 1,
        );
    }
}

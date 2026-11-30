<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use DukkanStack\Modules\Identity\DTOs\CustomerAddressDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StorefrontUpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string|Unique>>
     */
    public function rules(): array
    {
        $authId = $this->user()?->getAuthIdentifier();
        $userId = is_numeric($authId) ? (int) $authId : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'line1' => ['nullable', 'string', 'max:255', 'required_with:city,governorate'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120', 'required_with:line1,governorate'],
            'governorate' => ['nullable', 'string', 'max:120', 'required_with:line1,city'],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function defaultShippingAddressDTO(): ?CustomerAddressDTO
    {
        $line1 = is_string($this->input('line1')) ? trim($this->input('line1')) : '';
        $city = is_string($this->input('city')) ? trim($this->input('city')) : '';
        $governorate = is_string($this->input('governorate')) ? trim($this->input('governorate')) : '';

        if ($line1 === '' && $city === '' && $governorate === '') {
            return null;
        }

        $line2 = is_string($this->input('line2')) && trim($this->input('line2')) !== ''
            ? trim($this->input('line2'))
            : null;
        $postalCode = is_string($this->input('postal_code')) && trim($this->input('postal_code')) !== ''
            ? trim($this->input('postal_code'))
            : null;

        return new CustomerAddressDTO(
            line1: $line1,
            line2: $line2,
            city: $city,
            governorate: $governorate,
            postalCode: $postalCode,
            country: 'EG',
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Support;

use DukkanStack\Modules\Cart\DTOs\CartContextDTO;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class StorefrontCartSession
{
    public const string SESSION_KEY = 'storefront_cart_token';

    public function resolveContext(Request $request): CartContextDTO
    {
        $authId = $request->user()?->getAuthIdentifier();

        if (is_numeric($authId)) {
            return new CartContextDTO(
                userId: (int) $authId,
                guestToken: null,
            );
        }

        $token = $request->session()->get(self::SESSION_KEY);

        if (! is_string($token) || trim($token) === '') {
            $token = 'web-'.Str::uuid()->toString();
            $request->session()->put(self::SESSION_KEY, $token);
        }

        return new CartContextDTO(
            userId: null,
            guestToken: $token,
        );
    }

    public function peekGuestToken(Request $request): ?string
    {
        $token = $request->session()->get(self::SESSION_KEY);

        return is_string($token) && trim($token) !== '' ? trim($token) : null;
    }

    public function forgetGuestToken(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }
}

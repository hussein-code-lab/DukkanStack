<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StorefrontLoginRequest;
use App\Http\Requests\Storefront\StorefrontRegisterRequest;
use App\Support\StorefrontCartSession;
use DomainException;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Identity\Contracts\IdentityContract;
use DukkanStack\Modules\Identity\DTOs\AuthenticateCustomerDTO;
use DukkanStack\Modules\Identity\DTOs\RegisterCustomerDTO;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('storefront.auth.login');
    }

    public function login(
        StorefrontLoginRequest $request,
        IdentityContract $identity,
        CartContract $cart,
        StorefrontCartSession $cartSession,
    ): RedirectResponse {
        /** @var array{email: string, password: string, remember?: mixed} $validated */
        $validated = $request->validated();
        $guestToken = $cartSession->peekGuestToken($request);

        try {
            $userDto = $identity->authenticateCustomer(new AuthenticateCustomerDTO(
                email: $validated['email'],
                password: $validated['password'],
            ));
        } catch (DomainException $exception) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => $exception->getMessage()]);
        }

        Auth::guard('web')->loginUsingId($userDto->id, $request->boolean('remember'));
        $request->session()->regenerate();

        $cart->mergeGuestCartIntoUser($guestToken, $userDto->id);
        $cartSession->forgetGuestToken($request);

        return redirect()
            ->intended(route('storefront.account.orders'))
            ->with('toast_success', __('storefront.auth.toast_welcome_back', ['name' => $userDto->name]));
    }

    public function showRegister(): View
    {
        return view('storefront.auth.register');
    }

    public function register(
        StorefrontRegisterRequest $request,
        IdentityContract $identity,
        CartContract $cart,
        StorefrontCartSession $cartSession,
    ): RedirectResponse {
        /** @var array{name: string, email: string, phone?: string|null, password: string} $validated */
        $validated = $request->validated();
        $guestToken = $cartSession->peekGuestToken($request);

        $userDto = $identity->registerCustomer(new RegisterCustomerDTO(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            phone: $validated['phone'] ?? null,
        ));

        Auth::guard('web')->loginUsingId($userDto->id);
        $request->session()->regenerate();

        $cart->mergeGuestCartIntoUser($guestToken, $userDto->id);
        $cartSession->forgetGuestToken($request);

        return redirect()
            ->route('storefront.account.orders')
            ->with('toast_success', __('storefront.auth.toast_registered', ['name' => $userDto->name]));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('storefront.home')
            ->with('toast_success', __('storefront.auth.toast_logged_out'));
    }
}

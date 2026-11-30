<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Support\StorefrontCartSession;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Identity\Contracts\IdentityContract;
use Illuminate\Http\Request;
use Illuminate\View\View;

final readonly class StorefrontLayoutComposer
{
    public function __construct(
        private CatalogReadContract $catalog,
        private CartContract $cart,
        private IdentityContract $identity,
        private StorefrontCartSession $cartSession,
        private Request $request,
    ) {}

    public function compose(View $view): void
    {
        $context = $this->cartSession->resolveContext($this->request);
        $authId = $this->request->user()?->getAuthIdentifier();
        $customerProfile = is_numeric($authId)
            ? $this->identity->findCustomerById((int) $authId)
            : null;

        $view->with([
            'navCategories' => $this->catalog->getCategories(),
            'navCart' => $this->cart->getCartForContext($context),
            'isAuthenticated' => $customerProfile !== null,
            'customerProfile' => $customerProfile,
            'isAdminUser' => $customerProfile !== null && $customerProfile->isAdmin,
            'authUserEmail' => $customerProfile?->email,
            'authUserName' => $customerProfile?->name,
        ]);
    }
}

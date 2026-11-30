<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Support\StorefrontCartSession;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use Illuminate\Http\Request;
use Illuminate\View\View;

final readonly class StorefrontLayoutComposer
{
    public function __construct(
        private CatalogReadContract $catalog,
        private CartContract $cart,
        private StorefrontCartSession $cartSession,
        private Request $request,
    ) {}

    public function compose(View $view): void
    {
        $context = $this->cartSession->resolveContext($this->request);
        $user = $this->request->user();

        $view->with([
            'navCategories' => $this->catalog->getCategories(),
            'navCart' => $this->cart->getCartForContext($context),
            'isAdminUser' => $user !== null && (bool) $user->getAttribute('is_admin'),
            'authUserEmail' => $user !== null && is_string($user->getAttribute('email')) ? $user->getAttribute('email') : null,
            'authUserName' => $user !== null && is_string($user->getAttribute('name')) ? $user->getAttribute('name') : null,
        ]);
    }
}

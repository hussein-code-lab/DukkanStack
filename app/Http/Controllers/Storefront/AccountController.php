<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StorefrontUpdateProfileRequest;
use DukkanStack\Modules\Identity\Contracts\IdentityContract;
use DukkanStack\Modules\Identity\DTOs\UpdateCustomerProfileDTO;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class AccountController extends Controller
{
    public function index(
        Request $request,
        IdentityContract $identity,
        OrderContract $orders,
    ): View {
        $userId = $this->resolveAuthenticatedUserId($request);
        $profile = $identity->findCustomerById($userId);

        if ($profile === null) {
            throw new AccessDeniedHttpException('Customer account not found.');
        }

        $stats = $orders->getCustomerOrderStats($userId);
        $recentOrders = $orders->getOrdersForUser($userId, perPage: 3, page: 1)->items;

        return view('storefront.account.index', [
            'profile' => $profile,
            'stats' => $stats,
            'recentOrders' => $recentOrders,
        ]);
    }

    public function update(
        StorefrontUpdateProfileRequest $request,
        IdentityContract $identity,
    ): RedirectResponse {
        $userId = $this->resolveAuthenticatedUserId($request);

        /** @var array{name: string, email: string, phone?: string|null} $validated */
        $validated = $request->validated();

        $identity->updateCustomerProfile(new UpdateCustomerProfileDTO(
            userId: $userId,
            name: $validated['name'],
            email: $validated['email'],
            phone: $validated['phone'] ?? null,
            defaultShippingAddress: $request->defaultShippingAddressDTO(),
        ));

        return redirect()
            ->route('storefront.account.index')
            ->with('toast_success', __('storefront.account.toast_profile_saved'));
    }

    public function orders(
        Request $request,
        IdentityContract $identity,
        OrderContract $orders,
    ): View {
        $userId = $this->resolveAuthenticatedUserId($request);
        $profile = $identity->findCustomerById($userId);

        if ($profile === null) {
            throw new AccessDeniedHttpException('Customer account not found.');
        }

        $rawPage = $request->query('page', 1);
        $page = is_numeric($rawPage) ? max(1, (int) $rawPage) : 1;

        $paginated = $orders->getOrdersForUser($userId, perPage: 10, page: $page);
        $stats = $orders->getCustomerOrderStats($userId);

        $paginator = new LengthAwarePaginator(
            items: $paginated->items,
            total: $paginated->total,
            perPage: $paginated->perPage,
            currentPage: $paginated->currentPage,
            options: [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        return view('storefront.account.orders', [
            'profile' => $profile,
            'orders' => $paginator,
            'stats' => $stats,
        ]);
    }

    private function resolveAuthenticatedUserId(Request $request): int
    {
        $authId = $request->user()?->getAuthIdentifier();

        if (! is_numeric($authId)) {
            throw new AccessDeniedHttpException('Authentication required.');
        }

        return (int) $authId;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(string $locale, Request $request): RedirectResponse
    {
        $supported = config('app.supported_locales', ['ar', 'en']);
        $supportedLocales = is_array($supported) ? $supported : ['ar', 'en'];

        $normalized = strtolower(trim($locale));

        if (in_array($normalized, $supportedLocales, true)) {
            $request->session()->put(SetLocaleMiddleware::SESSION_KEY, $normalized);
            app()->setLocale($normalized);
        }

        return back();
    }
}

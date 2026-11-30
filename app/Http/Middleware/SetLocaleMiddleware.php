<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocaleMiddleware
{
    public const string SESSION_KEY = 'locale';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales', ['ar', 'en']);
        $supportedLocales = is_array($supported) ? $supported : ['ar', 'en'];

        $sessionLocale = $request->hasSession()
            ? $request->session()->get(self::SESSION_KEY)
            : null;

        if (is_string($sessionLocale) && in_array($sessionLocale, $supportedLocales, true)) {
            app()->setLocale($sessionLocale);
        }

        return $next($request);
    }
}

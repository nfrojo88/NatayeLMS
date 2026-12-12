<?php

namespace App\Domains\Localization\Http\Middleware;

use App\Domains\Localization\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API requests: the Accept-Language header, then the user's saved language.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        Locales::apply(Locales::fromHeader($request->header('Accept-Language')) ?? Locales::resolve($request->user(), null));

        return $next($request);
    }
}

<?php

namespace App\Domains\Localization\Http\Middleware;

use App\Domains\Localization\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Web requests: the user's language, or the one chosen before signing in.
 * ResolveCurrentSchool falls back to the school's default afterwards.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        Locales::apply(Locales::resolve($request->user(), $request->hasSession() ? $request->session()->get(Locales::SESSION_KEY) : null));

        return $next($request);
    }
}

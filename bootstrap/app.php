<?php

use App\Domains\Identity\Http\Middleware\EnsureApiUserIsActive;
use App\Domains\Identity\Http\Middleware\EnsureUserIsActive;
use App\Domains\Localization\Http\Middleware\SetApiLocale;
use App\Domains\Localization\Http\Middleware\SetLocale;
use App\Domains\Tenancy\Http\Middleware\ResolveApiSchool;
use App\Domains\Tenancy\Http\Middleware\ResolveCurrentSchool;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'school' => ResolveCurrentSchool::class,
            'active' => EnsureUserIsActive::class,
            'api.school' => ResolveApiSchool::class,
            'api.active' => EnsureApiUserIsActive::class,
            'api.locale' => SetApiLocale::class,
        ]);

        $middleware->web(append: [SetLocale::class, SecurityHeaders::class]);

        // The light/dark choice is set by the page script, so it is a plain cookie.
        $middleware->encryptCookies(except: ['theme']);

        // The current school must be known before route model binding runs,
        // so bound school-owned models are looked up inside that school only.
        $middleware->appendToPriorityList(AuthenticatesRequests::class, EnsureUserIsActive::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolveCurrentSchool::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolveApiSchool::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

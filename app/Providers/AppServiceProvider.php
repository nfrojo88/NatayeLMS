<?php

namespace App\Providers;

use App\Domains\Access\PermissionRegistry;
use App\Domains\Access\Policies\SchoolMembershipPolicy;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Http\Middleware\ResolveCurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentSchool::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->registerGates();

        // A new sign-in always starts without a chosen school.
        Event::listen(Login::class, fn () => session()->forget(ResolveCurrentSchool::SESSION_KEY));
    }

    private function registerGates(): void
    {
        Gate::define('platform.manage', fn (User $user) => $user->is_platform_admin && $user->isActive());

        // Each permission code is a gate, checked against the user's
        // membership in the current school.
        foreach (PermissionRegistry::codes() as $code) {
            Gate::define($code, function (User $user) use ($code) {
                $membership = app(CurrentSchool::class)->membership();

                return $membership !== null
                    && $membership->user_id === $user->id
                    && $membership->hasPermission($code);
            });
        }

        Gate::policy(SchoolMembership::class, SchoolMembershipPolicy::class);
    }
}

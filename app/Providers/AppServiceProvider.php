<?php

namespace App\Providers;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Policies\ClassOfferingPolicy;
use App\Domains\Access\PermissionRegistry;
use App\Domains\Access\Policies\SchoolMembershipPolicy;
use App\Domains\Learning\Actions\SyncCourseEnrollments;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Policies\CoursePolicy;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Http\Middleware\ResolveCurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Video\Models\Video;
use App\Domains\Video\Policies\VideoPolicy;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        // Public admission pages (Phase 52): their own counters, so opening
        // the page does not use up the attempts to send the form.
        RateLimiter::for('applications', fn (Request $request) => Limit::perMinute(5)->by('apply|'.$request->ip()));
        RateLimiter::for('application-checks', fn (Request $request) => Limit::perMinute(10)->by('apply-check|'.$request->ip()));

        // Course rosters follow section enrollments, whichever screen,
        // import or action changed them.
        Enrollment::saved(function (Enrollment $enrollment): void {
            if ($enrollment->wasRecentlyCreated || $enrollment->wasChanged(['status', 'section_id'])) {
                app(SyncCourseEnrollments::class)->forSections([
                    $enrollment->section_id,
                    $enrollment->getPrevious()['section_id'] ?? null,
                ]);
            }
        });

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
        Gate::policy(ClassOffering::class, ClassOfferingPolicy::class);
        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(Video::class, VideoPolicy::class);
    }
}

<?php

namespace App\Domains\Tenancy\Http\Middleware;

use App\Domains\Communication\MessagingAccess;
use App\Domains\Localization\Locales;
use App\Domains\Search\QuickSearch;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the current school from the signed-in user's chosen membership.
 *
 * Runs before route model binding (see bootstrap/app.php) so bound
 * school-owned models are resolved inside the current school only.
 */
class ResolveCurrentSchool
{
    public const SESSION_KEY = 'current_school_id';

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $memberships = $user->accessibleMemberships()->with('school')->get();
        $chosenId = $request->session()->get(self::SESSION_KEY);

        /** @var SchoolMembership|null $membership */
        $membership = $chosenId !== null
            ? $memberships->firstWhere('school_id', (int) $chosenId)
            : null;

        if ($membership === null && $memberships->count() === 1) {
            $membership = $memberships->first();
        }

        if ($membership === null) {
            $request->session()->forget(self::SESSION_KEY);

            if ($memberships->count() > 1) {
                return redirect()->route('schools.select');
            }

            if ($user->is_platform_admin) {
                return redirect()->route('platform.schools.index');
            }

            return response()->view('errors.no-school', status: 403);
        }

        $request->session()->put(self::SESSION_KEY, $membership->school_id);

        // A school can require two-step sign-in for its staff (Decision #71).
        if ($membership->school->setting('require_two_factor_staff') && ! $user->hasEnabledTwoFactorAuthentication() && $membership->isStaff()) {
            return redirect()->route('account.show')->with('status', __('Your school requires two-step sign-in for staff. Set it up below to continue.'));
        }
        $this->currentSchool->set($membership->school, $membership);
        Locales::apply(Locales::resolve($user, $request->session()->get(Locales::SESSION_KEY), $membership->school));

        View::share('currentSchool', $membership->school);
        View::share('currentMembership', $membership);
        View::share('switchableSchools', $memberships->count() > 1);
        View::share('unreadNotifications', $user->unreadNotifications()->where('school_id', $membership->school_id)->count());

        $messaging = app(MessagingAccess::class);
        View::share('showMessages', $messaging->canUse());
        View::share('unreadMessages', $messaging->unreadCount($user));
        View::share('canSearch', app(QuickSearch::class)->available($user));

        return $next($request);
    }
}

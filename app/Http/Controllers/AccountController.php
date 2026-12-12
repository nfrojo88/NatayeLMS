<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The signed-in user's own account: profile, password, two-step sign-in,
 * signed-in browsers and mobile app tokens. Profile, password and
 * two-step sign-in are saved through Fortify's routes.
 */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $status = session('status');

        return view('account.show', [
            'user' => $user,
            'twoFactorPending' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
            'twoFactorOn' => $user->hasEnabledTwoFactorAuthentication(),
            // Changing two-step sign-in needs a recently confirmed password (Fortify).
            'passwordConfirmed' => now()->unix() - (int) $request->session()->get('auth.password_confirmed_at', 0) < (int) config('auth.password_timeout', 10800),
            'showRecoveryCodes' => in_array($status, ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true),
            'sessions' => $this->sessions($request),
            'tokens' => $user->tokens()->latest()->get(),
        ]);
    }

    /**
     * Sign out every other browser. Needs the current password.
     */
    public function logoutOtherDevices(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        Auth::logoutOtherDevices($request->input('password'));

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('status', __('You were signed out on your other devices.'));
    }

    public function destroyToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->firstOrFail()->delete();

        return back()->with('status', __('The app was signed out.'));
    }

    /**
     * @return list<array{agent: string, ip: ?string, last_active: Carbon, current: bool}>
     */
    private function sessions(Request $request): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($row) => [
                'agent' => self::describeAgent((string) $row->user_agent),
                'ip' => $row->ip_address,
                'last_active' => now()->setTimestamp($row->last_activity),
                'current' => $row->id === $request->session()->getId(),
            ])
            ->all();
    }

    /**
     * "Chrome on Android" from a user-agent string; good enough to recognise a device.
     */
    public static function describeAgent(string $agent): string
    {
        $browser = match (true) {
            Str::contains($agent, 'Edg/') => 'Edge',
            Str::contains($agent, ['OPR/', 'Opera']) => 'Opera',
            Str::contains($agent, ['Chrome/', 'CriOS/']) => 'Chrome',
            Str::contains($agent, ['Firefox/', 'FxiOS/']) => 'Firefox',
            Str::contains($agent, 'Safari/') => 'Safari',
            default => __('Unknown browser'),
        };

        $system = match (true) {
            Str::contains($agent, 'Android') => 'Android',
            Str::contains($agent, ['iPhone', 'iPad']) => 'iOS',
            Str::contains($agent, 'Windows') => 'Windows',
            Str::contains($agent, ['Macintosh', 'Mac OS']) => 'macOS',
            Str::contains($agent, 'Linux') => 'Linux',
            default => __('unknown system'),
        };

        return __(':browser on :system', ['browser' => $browser, 'system' => $system]);
    }
}

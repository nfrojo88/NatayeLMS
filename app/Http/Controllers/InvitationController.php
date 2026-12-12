<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use App\Domains\Access\Actions\AcceptInvitation;
use App\Domains\Access\Notifications\SchoolInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Invitation links are signed URLs that let a new person choose a password.
 */
class InvitationController extends Controller
{
    use PasswordValidationRules;

    public function show(Request $request, User $user): View|RedirectResponse
    {
        if ($user->hasAcceptedInvitation()) {
            return redirect()->route('login')->with('status', __('Your invitation was already accepted. Please sign in.'));
        }

        abort_unless(SchoolInvitation::linkMatches($user, $request->query('for')), 403, __('This invitation link is no longer valid. Ask your school to send a new one.'));

        return view('invitations.accept', ['user' => $user, 'action' => $request->fullUrl()]);
    }

    public function store(Request $request, User $user, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        if ($user->hasAcceptedInvitation()) {
            return redirect()->route('login')->with('status', __('Your invitation was already accepted. Please sign in.'));
        }

        abort_unless($user->isActive() && SchoolInvitation::linkMatches($user, $request->query('for')), 403);

        $validated = $request->validate(['password' => $this->passwordRules()]);

        $acceptInvitation->handle($user, $validated['password']);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}

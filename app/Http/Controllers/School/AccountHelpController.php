<?php

namespace App\Http\Controllers\School;

use App\Domains\Access\Actions\HelpWithAccount;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Account help for a member of the current school (Decision #76). The
 * permission depends on who the member is: staff, student or guardian.
 */
class AccountHelpController extends Controller
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly HelpWithAccount $help,
    ) {}

    /**
     * A page of its own, for members without one (guardians).
     */
    public function show(SchoolMembership $membership): View
    {
        $this->authorizeFor($membership);

        return view('school.members.account', ['membership' => $membership->load('user')]);
    }

    public function email(Request $request, SchoolMembership $membership): RedirectResponse
    {
        $this->authorizeFor($membership);
        $data = $request->validateWithBag('account', ['email' => ['required', 'email', 'max:255']]);

        $this->help->changeEmail($membership, $request->user(), $data['email']);

        return back()->with('status', $membership->user->hasAcceptedInvitation()
            ? __('Sign-in email changed. Both addresses were told by email.')
            : __('Email corrected and a new invitation sent.'));
    }

    public function invitation(Request $request, SchoolMembership $membership): RedirectResponse
    {
        $this->authorizeFor($membership);
        $this->help->resendInvitation($membership, $request->user());

        return back()->with('status', __('Invitation sent again to :email.', ['email' => $membership->user->email]));
    }

    public function twoFactor(Request $request, SchoolMembership $membership): RedirectResponse
    {
        $this->authorizeFor($membership);
        $this->help->resetTwoFactor($membership, $request->user());

        return back()->with('status', __('Two-step sign-in was turned off for :name. They can set it up again under My account.', ['name' => $membership->user->name]));
    }

    private function authorizeFor(SchoolMembership $membership): void
    {
        abort_unless($membership->school_id === $this->currentSchool->id(), 404);
        abort_if(request()->user()->cannot(HelpWithAccount::permissionFor($membership)), 403);
    }
}

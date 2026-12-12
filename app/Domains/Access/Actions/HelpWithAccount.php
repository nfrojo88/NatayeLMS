<?php

namespace App\Domains\Access\Actions;

use App\Domains\Access\Notifications\AccountChanged;
use App\Domains\Access\Notifications\SchoolInvitation;
use App\Domains\Access\SystemRoles;
use App\Domains\Audit\AuditLogger;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\SchoolScope;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Account help a school gives its own members (Decision #76): correct the
 * sign-in email, send the invitation again, turn off two-step sign-in for
 * someone who lost their phone. Only for people who belong to this school
 * alone, so one school cannot take over an account another school uses.
 */
class HelpWithAccount
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * The permission that covers this member's account.
     */
    public static function permissionFor(SchoolMembership $membership): string
    {
        return match (true) {
            $membership->isStaff() => 'staff.manage',
            $membership->hasRole(SystemRoles::STUDENT) => 'students.manage',
            default => 'guardians.manage',
        };
    }

    /**
     * Why the acting user cannot help with this account, or null if they can.
     */
    public static function refusal(SchoolMembership $membership, User $actor): ?string
    {
        $user = $membership->user;

        return match (true) {
            Gate::forUser($actor)->denies(self::permissionFor($membership)) => __('You do not have permission to change this account.'),
            $user->id === $actor->id => __('Change your own account under My account.'),
            (bool) $user->is_platform_admin => __('This account belongs to the Nataye team. Contact them to change it.'),
            SchoolMembership::withoutGlobalScope(SchoolScope::class)->where('user_id', $user->id)->where('school_id', '!=', $membership->school_id)->exists() => __('This person also belongs to another school, so only the Nataye team can change their sign-in.'),
            default => null,
        };
    }

    public function changeEmail(SchoolMembership $membership, User $actor, string $email): void
    {
        $this->ensureAllowed($membership, $actor);
        $user = $membership->user;
        $email = mb_strtolower(trim($email));
        $old = $user->email;

        if ($email === $old) {
            return;
        }

        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['account' => __('Another account already uses this email.')]);
        }

        DB::transaction(function () use ($user, $membership, $email, $old) {
            $user->forceFill(['email' => $email, 'email_verified_at' => null])->save();
            $this->audit->record('account.email_changed', $user, ['email' => $old], ['email' => $email], $membership->school_id);
        });

        $school = $membership->school;

        if ($user->hasAcceptedInvitation()) {
            Notification::route('mail', $old)->notify(new AccountChanged(AccountChanged::EMAIL_CHANGED_OLD, $school->name, $user->name, $email));
            $user->notify(new AccountChanged(AccountChanged::EMAIL_CHANGED_NEW, $school->name, $user->name));
        } else {
            // The first invitation went to the wrong address: send a fresh one to the right one.
            $user->notify(new SchoolInvitation($school));
        }
    }

    public function resendInvitation(SchoolMembership $membership, User $actor): void
    {
        $this->ensureAllowed($membership, $actor);

        if ($membership->user->hasAcceptedInvitation()) {
            throw ValidationException::withMessages(['account' => __('This person has already accepted the invitation.')]);
        }

        $membership->user->notify(new SchoolInvitation($membership->school));
        $this->audit->record('account.invitation_resent', $membership->user, null, null, $membership->school_id);
    }

    public function resetTwoFactor(SchoolMembership $membership, User $actor): void
    {
        $this->ensureAllowed($membership, $actor);
        $user = $membership->user;

        if ($user->two_factor_secret === null) {
            return;
        }

        DB::transaction(function () use ($user, $membership) {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
            $this->audit->record('account.two_factor_reset', $user, null, null, $membership->school_id);
        });

        $user->notify(new AccountChanged(AccountChanged::TWO_FACTOR_RESET, $membership->school->name, $user->name));
    }

    private function ensureAllowed(SchoolMembership $membership, User $actor): void
    {
        if (($reason = self::refusal($membership, $actor)) !== null) {
            throw ValidationException::withMessages(['account' => $reason]);
        }
    }
}

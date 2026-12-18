<?php

namespace App\Console\Commands;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Models\AcademySubscription;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * A week before a Nataye Academy subscription ends, remind whoever can renew
 * it (Decision #114): the school's admins for a school subscription; the
 * student and their verified parents for a student one. Sent once, and not
 * when a renewal is already in place.
 */
class SendAcademyRenewalReminders extends Command
{
    public const DAYS_BEFORE = 7;

    protected $signature = 'nataye:academy-renewals';

    protected $description = 'Remind schools and families that their Nataye Academy subscription ends soon';

    public function handle(Academy $academy): int
    {
        $today = $academy->today();
        $until = CarbonImmutable::parse($today)->addDays(self::DAYS_BEFORE)->toDateString();
        $sent = 0;

        AcademySubscription::activeOn($today)->whereNull('reminded_at')->whereDate('ends_on', '<=', $until)->with('plan', 'school')
            ->get()
            ->each(function (AcademySubscription $subscription) use (&$sent) {
                $subscription->update(['reminded_at' => now()]);
                if ($this->renewed($subscription)) {
                    return;
                }
                $sent += $subscription->audience === Audience::School ? $this->remindSchool($subscription) : $this->remindStudent($subscription);
            });

        $this->info("{$sent} academy renewal reminders sent.");

        return self::SUCCESS;
    }

    private function renewed(AcademySubscription $subscription): bool
    {
        return AcademySubscription::whereNull('cancelled_at')->where('audience', $subscription->audience)
            ->when($subscription->audience === Audience::School, fn ($q) => $q->where('school_id', $subscription->school_id), fn ($q) => $q->where('user_id', $subscription->user_id))
            ->whereDate('starts_on', '>', $subscription->ends_on->toDateString())->exists();
    }

    private function remindSchool(AcademySubscription $subscription): int
    {
        $school = $subscription->school;
        if ($school === null) {
            return 0;
        }
        $admins = SchoolMembership::acrossSchools()->where('school_id', $school->id)->where('membership_status', MembershipStatus::Active)
            ->whereHas('roles.permissions', fn ($q) => $q->where('code', 'school.settings.manage'))
            ->with('user')->get()->pluck('user')->filter();

        $body = "The school's Nataye Academy subscription ({$subscription->plan->name}) ends on {$subscription->ends_on->format('j M Y')}. Renew it so students keep their lessons and exam practice.";
        $admins->each(fn (User $user) => $user->notify($this->notice($school, $body)));

        return $admins->count();
    }

    private function remindStudent(AcademySubscription $subscription): int
    {
        $student = Student::withoutGlobalScopes()->where('user_id', $subscription->user_id)->with('school')->first();
        $user = User::find($subscription->user_id);
        if ($student === null || $student->school === null || $user === null) {
            return 0;
        }

        $parents = User::whereIn('id', DB::table('student_guardians')->where('student_guardians.student_id', $student->id)->whereNotNull('student_guardians.verified_at')
            ->join('guardians', 'guardians.id', '=', 'student_guardians.guardian_id')->whereNotNull('guardians.user_id')->select('guardians.user_id'))->get();

        $body = "{$user->name}'s Nataye Academy subscription ({$subscription->plan->name}) ends on {$subscription->ends_on->format('j M Y')}. Renew it to keep the lessons and exam practice open.";
        $people = $parents->prepend($user)->unique('id');
        $people->each(fn (User $person) => $person->notify($this->notice($student->school, $body)));

        return $people->count();
    }

    private function notice(School $school, string $body): SchoolNotification
    {
        return new SchoolNotification($school->id, $school->name, SchoolNotification::KIND_ACADEMY, 'Nataye Academy ends soon', $body, route('academy.subscribe'));
    }
}

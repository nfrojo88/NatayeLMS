<?php

namespace App\Domains\Academy;

use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\RequestStatus;
use App\Domains\Academy\Models\AcademyAccessCode;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyLesson;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademySubscription;
use App\Domains\Academy\Models\AcademySubscriptionRequest;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Nataye Academy access (Decision #112). Content Nataye publishes opens with
 * a subscription: a school's covers everyone in the school, a student's
 * covers that student, and their verified parents may look too. Free
 * courses and free sample lessons are open to everyone.
 */
class Academy
{
    public const TIMEZONE = 'Africa/Addis_Ababa';

    public const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const MAX_CODES = 500;

    public function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->toDateString();
    }

    /**
     * The subscription that opens the academy for this user in this school, if any.
     */
    public function subscriptionFor(User $user, ?School $school): ?AcademySubscription
    {
        $today = $this->today();
        $own = AcademySubscription::activeOn($today)->where('audience', Audience::Student)
            ->whereIn('user_id', [$user->id, ...$this->childUserIds($user, $school)])->orderByDesc('ends_on')->first();

        return $own ?? ($school === null ? null : AcademySubscription::activeOn($today)->where('audience', Audience::School)
            ->where('school_id', $school->id)->orderByDesc('ends_on')->first());
    }

    public function hasAccess(User $user, ?School $school): bool
    {
        return $user->is_platform_admin || $this->subscriptionFor($user, $school) !== null;
    }

    public function canOpen(User $user, ?School $school, AcademyLesson $lesson): bool
    {
        return $lesson->is_free || $lesson->course->is_free || $this->hasAccess($user, $school);
    }

    /**
     * Start (or extend) a subscription. A new one begins the day after the
     * current one for the same school or student ends.
     */
    public function subscribe(Audience $audience, ?School $school, ?User $student, AcademyPlan $plan, string $source, ?User $by, ?string $note = null, ?AcademyAccessCode $code = null): AcademySubscription
    {
        $today = $this->today();
        $latest = AcademySubscription::whereNull('cancelled_at')->where('audience', $audience)
            ->when($audience === Audience::School, fn ($q) => $q->where('school_id', $school?->id), fn ($q) => $q->where('user_id', $student?->id))
            ->whereDate('ends_on', '>=', $today)->max('ends_on');
        $starts = $latest !== null ? CarbonImmutable::parse($latest)->addDay() : CarbonImmutable::parse($today);

        return AcademySubscription::create([
            'audience' => $audience,
            'school_id' => $audience === Audience::School ? $school?->id : null,
            'user_id' => $audience === Audience::Student ? $student?->id : null,
            'academy_plan_id' => $plan->id,
            'starts_on' => $starts->toDateString(),
            'ends_on' => $starts->addMonthsNoOverflow($plan->months)->subDay()->toDateString(),
            'source' => $source,
            'academy_access_code_id' => $code?->id,
            'note' => $note,
            'created_by_user_id' => $by?->id,
        ]);
    }

    /**
     * Use an access code for a student (the student themself, or a parent for their child).
     */
    public function redeem(string $code, User $student, User $by): AcademySubscription
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
        $formatted = strlen($code) === 11 && str_starts_with($code, 'NAT') ? 'NAT-'.substr($code, 3, 4).'-'.substr($code, 7, 4) : $code;

        return DB::transaction(function () use ($formatted, $student, $by) {
            $access = AcademyAccessCode::where('code', $formatted)->with('plan')->lockForUpdate()->first();
            if ($access === null) {
                throw ValidationException::withMessages(['code' => __('That code is not right. Check it and try again.')]);
            }
            if ($access->used_at !== null) {
                throw ValidationException::withMessages(['code' => __('That code has already been used.')]);
            }
            if ($access->expires_on !== null && $access->expires_on->toDateString() < $this->today()) {
                throw ValidationException::withMessages(['code' => __('That code has expired.')]);
            }

            $subscription = $this->subscribe(Audience::Student, null, $student, $access->plan, AcademySubscription::SOURCE_CODE, $by, null, $access);
            $access->update(['used_at' => now(), 'used_by_user_id' => $student->id]);

            return $subscription;
        });
    }

    /**
     * @return Collection<int, AcademyAccessCode>
     */
    public function generateCodes(AcademyPlan $plan, int $count, string $batch, ?string $expiresOn, User $by): Collection
    {
        if ($plan->audience !== Audience::Student) {
            throw ValidationException::withMessages(['academy_plan_id' => __('Codes are for student plans. Start school subscriptions from the subscriptions page.')]);
        }
        $count = max(1, min(self::MAX_CODES, $count));

        return DB::transaction(function () use ($plan, $count, $batch, $expiresOn, $by) {
            $codes = collect();
            while ($codes->count() < $count) {
                $code = 'NAT-'.$this->randomPart().'-'.$this->randomPart();
                if ($codes->contains('code', $code) || AcademyAccessCode::where('code', $code)->exists()) {
                    continue;
                }
                $codes->push(AcademyAccessCode::create([
                    'code' => $code, 'academy_plan_id' => $plan->id, 'batch' => $batch,
                    'expires_on' => $expiresOn, 'created_by_user_id' => $by->id,
                ]));
            }

            return $codes;
        });
    }

    public const MAX_PENDING_REQUESTS = 3;

    /**
     * Ask Nataye to open the academy after paying by Telebirr or bank.
     *
     * @param  array{phone: string, payment_reference?: ?string, note?: ?string}  $data
     */
    public function requestPlan(User $by, School $school, AcademyPlan $plan, ?User $student, array $data): AcademySubscriptionRequest
    {
        $pending = AcademySubscriptionRequest::where('requested_by_user_id', $by->id)->where('status', RequestStatus::Pending)->count();
        if ($pending >= self::MAX_PENDING_REQUESTS) {
            throw ValidationException::withMessages(['academy_plan_id' => __('You already have requests waiting for Nataye. Please wait for an answer.')]);
        }

        return AcademySubscriptionRequest::create([
            'audience' => $plan->audience, 'school_id' => $school->id, 'user_id' => $plan->audience === Audience::Student ? $student?->id : null,
            'requested_by_user_id' => $by->id, 'academy_plan_id' => $plan->id,
            'phone' => $data['phone'], 'payment_reference' => $data['payment_reference'] ?? null, 'note' => $data['note'] ?? null,
        ]);
    }

    public function activate(AcademySubscriptionRequest $request, User $by, ?string $note): AcademySubscription
    {
        abort_unless($request->status === RequestStatus::Pending, 404);
        $request->loadMissing('plan', 'school', 'user');

        $subscription = DB::transaction(function () use ($request, $by, $note) {
            $subscription = $this->subscribe($request->audience, $request->school, $request->user, $request->plan, AcademySubscription::SOURCE_MANUAL, $by,
                trim(($request->payment_reference ? __('Payment :ref', ['ref' => $request->payment_reference]).'. ' : '').($note ?? '')) ?: null);
            $request->update([
                'status' => RequestStatus::Activated, 'decision_note' => $note, 'academy_subscription_id' => $subscription->id,
                'decided_by_user_id' => $by->id, 'decided_at' => now(),
            ]);

            return $subscription;
        });

        $this->tell($request, 'Nataye Academy is open', "Your {$request->plan->name} subscription runs from {$subscription->starts_on->format('j M Y')} to {$subscription->ends_on->format('j M Y')}.");

        return $subscription;
    }

    public function decline(AcademySubscriptionRequest $request, User $by, string $note): void
    {
        abort_unless($request->status === RequestStatus::Pending, 404);
        $request->update(['status' => RequestStatus::Declined, 'decision_note' => $note, 'decided_by_user_id' => $by->id, 'decided_at' => now()]);
        $request->loadMissing('plan', 'school');
        $this->tell($request, 'Nataye Academy request not accepted', "Your request for {$request->plan->name} was not accepted: {$note}");
    }

    /**
     * Progress through a course for the user: lessons done out of lessons.
     *
     * @return array{done: int, total: int, percent: int}
     */
    public function progress(AcademyCourse $course, User $user): array
    {
        $ids = $course->lessons()->pluck('id');
        $done = $ids->isEmpty() ? 0 : DB::table('academy_lesson_progress')->where('user_id', $user->id)->whereIn('academy_lesson_id', $ids)->count();

        return ['done' => $done, 'total' => $ids->count(), 'percent' => $ids->isEmpty() ? 0 : (int) round($done * 100 / $ids->count())];
    }

    /**
     * Users of the parent's verified children in the school.
     *
     * @return list<int>
     */
    private function childUserIds(User $user, ?School $school): array
    {
        if ($school === null) {
            return [];
        }

        return StudentGuardian::withoutGlobalScopes()->where('student_guardians.school_id', $school->id)->whereNotNull('verified_at')
            ->join('guardians', 'guardians.id', '=', 'student_guardians.guardian_id')->where('guardians.user_id', $user->id)
            ->join('students', 'students.id', '=', 'student_guardians.student_id')->whereNotNull('students.user_id')
            ->pluck('students.user_id')->map(fn ($id) => (int) $id)->all();
    }

    private function tell(AcademySubscriptionRequest $request, string $title, string $body): void
    {
        $requester = $request->requestedBy()->first();
        if ($requester !== null) {
            $requester->notify(new SchoolNotification($request->school_id, $request->school->name, SchoolNotification::KIND_ACADEMY, $title, $body, route('academy.subscribe')));
        }
    }

    private function randomPart(): string
    {
        $out = '';
        for ($i = 0; $i < 4; $i++) {
            $out .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
        }

        return $out;
    }
}

<?php

namespace App\Domains\Fees;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Fees\Models\FeeBill;
use App\Domains\Fees\Models\FeeCharge;
use App\Domains\Fees\Models\FeePayment;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * School fees (Decision #118): the school charges a fee to a grade or to
 * every grade, each student gets a bill, and the office records what
 * families pay. Payments are not tied to one bill: they pay off the bills
 * that fall due first, so a family never has to say which fee they paid.
 */
class Fees
{
    /** Largest single fee or payment, to catch a typo with extra zeros. */
    public const MAX_AMOUNT = 1_000_000;

    /** Days between two reminders to the same family. */
    public const REMIND_EVERY_DAYS = 7;

    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    public static function money(int $birr): string
    {
        return __(':amount Birr', ['amount' => number_format($birr)]);
    }

    public function today(): string
    {
        return $this->currentSchool->require()->today()->toDateString();
    }

    public function currentYear(): ?AcademicYear
    {
        return AcademicYear::where('is_current', true)->first();
    }

    /**
     * Students the charge applies to: enrolled in its year (and grade) now.
     *
     * @return Collection<int, int>
     */
    public function eligibleStudentIds(FeeCharge $charge): Collection
    {
        return Enrollment::where('academic_year_id', $charge->academic_year_id)
            ->where('status', EnrollmentStatus::Active)
            ->when($charge->grade_id !== null, fn ($q) => $q->where('grade_id', $charge->grade_id))
            ->distinct()
            ->pluck('student_id');
    }

    /**
     * Create a charge and a bill for each student it applies to, and tell
     * their families.
     *
     * @param  array{academic_year_id: int, grade_id: int|null, name: string, amount_birr: int, due_on: string}  $data
     */
    public function charge(array $data): FeeCharge
    {
        $charge = DB::transaction(function () use ($data) {
            $charge = FeeCharge::create($data + ['created_by_membership_id' => $this->currentSchool->membership()?->id]);
            $this->createBills($charge, $this->eligibleStudentIds($charge));

            return $charge;
        });

        $this->announce($charge, $charge->bills()->pluck('student_id'));

        return $charge;
    }

    /**
     * Bill students who joined the year (or grade) after the charge was made.
     */
    public function billNewStudents(FeeCharge $charge): int
    {
        $missing = $this->eligibleStudentIds($charge)->diff($charge->bills()->pluck('student_id'))->values();
        $this->createBills($charge, $missing);
        $this->announce($charge, $missing);

        return $missing->count();
    }

    /**
     * @param  Collection<int, int>  $studentIds
     */
    private function createBills(FeeCharge $charge, Collection $studentIds): void
    {
        $now = now();
        foreach ($studentIds->chunk(500) as $chunk) {
            FeeBill::insertOrIgnore($chunk->map(fn (int $id) => [
                'school_id' => $charge->school_id,
                'fee_charge_id' => $charge->id,
                'student_id' => $id,
                'amount_birr' => $charge->amount_birr,
                'discount_birr' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        }
    }

    /**
     * @param  Collection<int, int>  $studentIds
     */
    private function announce(FeeCharge $charge, Collection $studentIds): void
    {
        $this->notify->guardians(
            $studentIds,
            SchoolNotification::KIND_FEES,
            "New school fee: {$charge->name}",
            'Amount: '.number_format($charge->amount_birr)." Birr. Please pay by {$charge->due_on->format('M j, Y')}.",
        );
    }

    /**
     * Change the amount owed on one bill, for a scholarship, a sibling
     * discount or a student who left.
     */
    public function discount(FeeBill $bill, int $discount, ?string $reason): void
    {
        if ($discount > $bill->amount_birr) {
            throw ValidationException::withMessages(['discount_birr' => __('The discount cannot be more than the fee.')]);
        }
        if ($discount > 0 && blank($reason)) {
            throw ValidationException::withMessages(['discount_reason' => __('Say why, for example "sibling discount" or "scholarship".')]);
        }

        $bill->update(['discount_birr' => $discount, 'discount_reason' => $discount > 0 ? trim((string) $reason) : null]);
    }

    /**
     * Record money received and give it the next receipt number.
     *
     * @param  array{amount_birr: int, method: string, reference: string|null, paid_on: string, note: string|null}  $data
     */
    public function record(Student $student, array $data): FeePayment
    {
        if ($data['paid_on'] > $this->today()) {
            throw ValidationException::withMessages(['paid_on' => __('The payment date cannot be in the future.')]);
        }

        $payment = null;
        for ($try = 0; $try < 3 && $payment === null; $try++) {
            try {
                $payment = DB::transaction(function () use ($student, $data) {
                    $last = (int) FeePayment::lockForUpdate()->max('receipt_number');

                    return FeePayment::create($data + [
                        'student_id' => $student->id,
                        'receipt_number' => $last + 1,
                        'recorded_by_membership_id' => $this->currentSchool->membership()?->id,
                    ]);
                });
            } catch (UniqueConstraintViolationException) {
                // Two desks took the same number at once: take the next one.
            }
        }
        $payment ?? throw ValidationException::withMessages(['amount_birr' => __('The payment could not be saved. Please try again.')]);

        $balance = $this->account($student)['balance'];
        $this->notify->guardians(
            [$student->id],
            SchoolNotification::KIND_FEES,
            'Payment received',
            'We received '.number_format($payment->amount_birr)." Birr (receipt {$payment->receipt()}). "
                .($balance > 0 ? 'Still to pay: '.number_format($balance).' Birr.' : 'Nothing more is owed for now.'),
        );

        return $payment;
    }

    public function void(FeePayment $payment, string $reason): bool
    {
        if ($payment->isVoid()) {
            return false;
        }

        $payment->update([
            'voided_at' => now(),
            'void_reason' => trim($reason),
            'voided_by_membership_id' => $this->currentSchool->membership()?->id,
        ]);

        return true;
    }

    /**
     * One student's fee account: bills oldest due first, each with how much
     * of it is paid; payments newest first; the totals.
     *
     * @return array{bills: Collection<int, FeeBill>, payments: Collection<int, FeePayment>, due: int, paid: int, balance: int, overdue: int}
     */
    public function account(Student $student): array
    {
        $bills = FeeBill::where('student_id', $student->id)
            ->with('charge.academicYear', 'charge.grade')
            ->get()
            ->sortBy(fn (FeeBill $b) => [$b->charge->due_on->toDateString(), $b->id])
            ->values();
        $payments = FeePayment::where('student_id', $student->id)->with('recordedBy.user', 'voidedBy.user')
            ->orderByDesc('paid_on')->orderByDesc('id')->get();

        $paid = (int) $payments->whereNull('voided_at')->sum('amount_birr');
        $left = $paid;
        foreach ($bills as $bill) {
            $bill->paid_birr = min($bill->due(), $left);
            $left -= $bill->paid_birr;
        }

        $due = (int) $bills->sum(fn (FeeBill $b) => $b->due());
        $today = $this->today();

        return [
            'bills' => $bills,
            'payments' => $payments,
            'due' => $due,
            'paid' => $paid,
            'balance' => $due - $paid,
            'overdue' => (int) $bills->filter(fn (FeeBill $b) => $b->charge->due_on->toDateString() < $today)
                ->sum(fn (FeeBill $b) => $b->due() - $b->paid_birr),
        ];
    }

    /**
     * Totals for every student with a bill or a payment, keyed by student id.
     * Payments pay the bills that fall due first, so what is overdue is what
     * was due before today less everything paid.
     *
     * @return Collection<int, array{due: int, paid: int, balance: int, overdue: int}>
     */
    public function balances(): Collection
    {
        $today = $this->today();
        $bills = FeeBill::query()
            ->join('fee_charges', 'fee_charges.id', '=', 'fee_bills.fee_charge_id')
            ->groupBy('fee_bills.student_id')
            ->selectRaw('fee_bills.student_id, SUM(GREATEST(CAST(fee_bills.amount_birr AS SIGNED) - CAST(fee_bills.discount_birr AS SIGNED), 0)) AS due')
            ->selectRaw('SUM(CASE WHEN fee_charges.due_on < ? THEN GREATEST(CAST(fee_bills.amount_birr AS SIGNED) - CAST(fee_bills.discount_birr AS SIGNED), 0) ELSE 0 END) AS due_before', [$today])
            ->get()->keyBy('student_id');
        $payments = FeePayment::valid()->groupBy('student_id')
            ->selectRaw('student_id, SUM(amount_birr) AS paid')
            ->pluck('paid', 'student_id');

        return $bills->keys()->merge($payments->keys())->unique()->mapWithKeys(function ($id) use ($bills, $payments) {
            $due = (int) ($bills[$id]->due ?? 0);
            $paid = (int) ($payments[$id] ?? 0);

            return [(int) $id => [
                'due' => $due,
                'paid' => $paid,
                'balance' => $due - $paid,
                'overdue' => max(0, (int) ($bills[$id]->due_before ?? 0) - $paid),
            ]];
        });
    }

    /**
     * How each bill of a charge stands: paid, part paid or unpaid.
     *
     * @return Collection<int, FeeBill>
     */
    public function chargeBills(FeeCharge $charge): Collection
    {
        $bills = $charge->bills()->with('student.activeEnrollment.section.grade')->get();
        $studentIds = $bills->pluck('student_id');

        // Allocate each student's payments across all their bills, oldest due first.
        $all = FeeBill::whereIn('student_id', $studentIds)
            ->join('fee_charges', 'fee_charges.id', '=', 'fee_bills.fee_charge_id')
            ->orderBy('fee_charges.due_on')->orderBy('fee_bills.id')
            ->get(['fee_bills.id', 'fee_bills.student_id', 'fee_bills.amount_birr', 'fee_bills.discount_birr']);
        $paid = FeePayment::valid()->whereIn('student_id', $studentIds)->groupBy('student_id')
            ->selectRaw('student_id, SUM(amount_birr) AS paid')->pluck('paid', 'student_id');

        $covered = [];
        foreach ($all->groupBy('student_id') as $studentId => $studentBills) {
            $left = (int) ($paid[$studentId] ?? 0);
            foreach ($studentBills as $b) {
                $covered[$b->id] = min($b->due(), $left);
                $left -= $covered[$b->id];
            }
        }

        return $bills->each(function (FeeBill $b) use ($covered, $charge) {
            $b->paid_birr = $covered[$b->id] ?? 0;
            $b->setRelation('charge', $charge);
        })
            ->sortBy(fn (FeeBill $b) => [$b->student->activeEnrollment?->section?->label() ?? 'zzz', $b->student->fullName()])
            ->values();
    }

    /**
     * Remind the families of these students about overdue fees, at most once
     * a week per student. Families without a parent account cannot be
     * reminded here. Returns how many families were reminded.
     *
     * @param  Collection<int, int>  $studentIds
     */
    public function remind(Collection $studentIds): int
    {
        $balances = $this->balances();
        $since = now()->subDays(self::REMIND_EVERY_DAYS);
        $today = $this->today();
        $count = 0;

        // Only families who can get a notice: a verified guardian with an account.
        $reachable = StudentGuardian::whereIn('student_id', $studentIds->unique())
            ->whereNotNull('verified_at')->where('can_receive_notifications', true)
            ->whereHas('guardian', fn ($q) => $q->whereNotNull('user_id'))
            ->pluck('student_id')->flip();

        foreach ($studentIds->unique() as $id) {
            $overdue = $balances[$id]['overdue'] ?? 0;
            if ($overdue <= 0 || ! $reachable->has($id)) {
                continue;
            }
            $bills = FeeBill::where('student_id', $id)
                ->whereHas('charge', fn ($q) => $q->where('due_on', '<', $today))
                ->get();
            if ($bills->contains(fn (FeeBill $b) => $b->reminded_at !== null && $b->reminded_at->greaterThan($since))) {
                continue;
            }
            $this->notify->guardians(
                [$id],
                SchoolNotification::KIND_FEES,
                'School fees overdue',
                'Overdue: '.number_format($overdue).' Birr. Please pay the school office, or contact it if you have already paid.',
            );
            FeeBill::whereIn('id', $bills->pluck('id'))->update(['reminded_at' => now()]);
            $count++;
        }

        return $count;
    }
}

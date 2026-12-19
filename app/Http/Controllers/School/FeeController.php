<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Grade;
use App\Domains\Fees\Fees;
use App\Domains\Fees\Models\FeeBill;
use App\Domains\Fees\Models\FeeCharge;
use App\Domains\Fees\Models\FeePayment;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * School fees for the office (Decision #118): charges, student accounts,
 * payments with receipts, who owes, and each day's takings.
 */
class FeeController extends Controller
{
    /** Longest note the school can give families about how to pay. */
    public const INSTRUCTIONS_MAX = 600;

    public function __construct(
        private readonly Fees $fees,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(Request $request): View
    {
        $years = AcademicYear::orderByDesc('start_date')->get();
        $year = $years->firstWhere('id', (int) $request->query('year')) ?? $years->firstWhere('is_current', true) ?? $years->first();
        $charges = $year === null ? collect() : FeeCharge::where('academic_year_id', $year->id)
            ->with('grade')->withCount('bills')
            ->withSum('bills', 'amount_birr')->withSum('bills', 'discount_birr')
            ->orderBy('due_on')->orderBy('id')->get();

        $balances = $this->fees->balances();
        $today = $this->fees->today();
        $todayPayments = FeePayment::valid()->where('paid_on', $today);

        return view('school.fees.index', [
            'years' => $years,
            'year' => $year,
            'charges' => $charges,
            'grades' => Grade::orderBy('sequence')->orderBy('grade_number')->get(),
            'billed' => (int) $charges->sum(fn (FeeCharge $c) => $c->bills_sum_amount_birr - $c->bills_sum_discount_birr),
            'collected' => $year === null ? 0 : (int) FeePayment::valid()
                ->whereBetween('paid_on', [$year->start_date->toDateString(), $year->end_date->toDateString()])->sum('amount_birr'),
            'owed' => (int) $balances->sum(fn ($b) => max(0, $b['balance'])),
            'overdue' => (int) $balances->sum('overdue'),
            'owingCount' => $balances->filter(fn ($b) => $b['balance'] > 0)->count(),
            'todayCount' => (clone $todayPayments)->count(),
            'todayTotal' => (int) $todayPayments->sum('amount_birr'),
            'instructions' => $this->currentSchool->require()->setting('fees_instructions'),
            'defaultDue' => $this->currentSchool->require()->today()->addDays(14)->toDateString(),
        ]);
    }

    public function storeCharge(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $this->currentSchool->id())],
            'grade_id' => ['nullable', 'integer', Rule::exists('grades', 'id')->where('school_id', $this->currentSchool->id())],
            'name' => ['required', 'string', 'max:100'],
            'amount_birr' => ['required', 'integer', 'min:1', 'max:'.Fees::MAX_AMOUNT],
            'due_on' => ['required', 'date_format:Y-m-d'],
        ]);
        $data['grade_id'] = isset($data['grade_id']) ? (int) $data['grade_id'] : null;
        $data['name'] = trim($data['name']);

        $charge = $this->fees->charge($data);
        $count = $charge->bills()->count();

        return redirect()->route('school.fees.charges.show', $charge)->with('status', $count === 0
            ? __('Fee created. No students are enrolled in that year or grade yet.')
            : trans_choice('{1} Fee created and :count student billed. Their families have been told.|[2,*] Fee created and :count students billed. Their families have been told.', $count));
    }

    public function showCharge(FeeCharge $charge): View
    {
        $charge->load('grade', 'academicYear');
        $bills = $this->fees->chargeBills($charge);

        return view('school.fees.charge', [
            'charge' => $charge,
            'bills' => $bills,
            'missing' => $this->fees->eligibleStudentIds($charge)->diff($bills->pluck('student_id'))->count(),
            'today' => $this->fees->today(),
        ]);
    }

    public function updateCharge(Request $request, FeeCharge $charge): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'due_on' => ['required', 'date_format:Y-m-d'],
        ]);
        $charge->update(['name' => trim($data['name']), 'due_on' => $data['due_on']]);

        return back()->with('status', __('Fee saved.'));
    }

    public function destroyCharge(FeeCharge $charge): RedirectResponse
    {
        if ($this->fees->chargeBills($charge)->contains(fn (FeeBill $b) => $b->paid_birr > 0)) {
            return back()->withErrors(['charge' => __('Some families have already paid towards this fee. Give a discount on their bills instead of deleting it.')]);
        }
        $charge->delete();

        return redirect()->route('school.fees.index')->with('status', __('Fee deleted.'));
    }

    public function billNew(FeeCharge $charge): RedirectResponse
    {
        $count = $this->fees->billNewStudents($charge);

        return back()->with('status', trans_choice('{0} Every student is billed already.|{1} :count more student billed.|[2,*] :count more students billed.', $count));
    }

    public function student(Student $student): View
    {
        $student->load('activeEnrollment.section.grade', 'guardianLinks.guardian');

        return view('school.fees.student', [
            'student' => $student,
            'account' => $this->fees->account($student),
            'today' => $this->fees->today(),
        ]);
    }

    public function find(Request $request): RedirectResponse
    {
        $data = $request->validate(['admission_number' => ['required', 'string', 'max:50']]);
        $student = Student::where('admission_number', trim($data['admission_number']))->first()
            ?? throw ValidationException::withMessages(['admission_number' => __('No student has this admission number.')]);

        return redirect()->route('school.fees.students.show', $student);
    }

    public function storePayment(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'amount_birr' => ['required', 'integer', 'min:1', 'max:'.Fees::MAX_AMOUNT],
            'method' => ['required', Rule::in(FeePayment::METHODS)],
            'reference' => [Rule::requiredIf(fn () => in_array($request->input('method'), ['bank', 'telebirr', 'cheque'], true)), 'nullable', 'string', 'max:100'],
            'paid_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'reference.required' => __('Enter the transaction or cheque number.'),
        ]);
        $data['reference'] = filled($data['reference'] ?? null) ? trim($data['reference']) : null;
        $data['note'] = filled($data['note'] ?? null) ? trim($data['note']) : null;

        $payment = $this->fees->record($student, $data);

        return redirect()->route('school.fees.students.show', $student)
            ->with('status', __('Payment recorded. Receipt :number.', ['number' => $payment->receipt()]))
            ->with('receipt', $payment->id);
    }

    public function discount(Request $request, FeeBill $bill): RedirectResponse
    {
        $data = $request->validate([
            'discount_birr' => ['required', 'integer', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:150'],
        ]);
        $this->fees->discount($bill, (int) $data['discount_birr'], $data['discount_reason'] ?? null);

        return back()->with('status', __('Discount saved.'));
    }

    public function void(Request $request, FeePayment $payment): RedirectResponse
    {
        $data = $request->validate(['void_reason' => ['required', 'string', 'max:200']]);

        return back()->with('status', $this->fees->void($payment, $data['void_reason'])
            ? __('Receipt :number cancelled. The amount no longer counts as paid.', ['number' => $payment->receipt()])
            : __('This receipt was already cancelled.'));
    }

    public function receipt(FeePayment $payment): View
    {
        return $this->receiptView($payment, route('school.fees.students.show', $payment->student_id));
    }

    /**
     * Shared with the parent portal.
     */
    public function receiptView(FeePayment $payment, string $back): View
    {
        $payment->load('student.activeEnrollment.section.grade', 'recordedBy.user');

        return view('school.fees.receipt', [
            'payment' => $payment,
            'balance' => $this->fees->account($payment->student)['balance'],
            'back' => $back,
        ]);
    }

    public function owing(Request $request): View
    {
        $gradeId = $request->integer('grade') ?: null;
        $overdueOnly = $request->boolean('overdue');
        $balances = $this->fees->balances()->filter(fn ($b) => $overdueOnly ? $b['overdue'] > 0 : $b['balance'] > 0);

        $students = Student::whereIn('id', $balances->keys())
            ->with(['activeEnrollment.section.grade', 'guardianLinks.guardian'])
            ->get()
            ->when($gradeId !== null, fn ($c) => $c->filter(fn (Student $s) => $s->activeEnrollment?->grade_id === $gradeId))
            ->sortBy(fn (Student $s) => [$s->activeEnrollment?->section?->label() ?? 'zzz', $s->fullName()])
            ->values();

        return view($request->boolean('print') ? 'school.fees.owing-print' : 'school.fees.owing', [
            'students' => $students,
            'balances' => $balances,
            'grades' => Grade::orderBy('sequence')->orderBy('grade_number')->get(),
            'gradeId' => $gradeId,
            'overdueOnly' => $overdueOnly,
        ]);
    }

    public function remind(Request $request): RedirectResponse
    {
        $data = $request->validate(['student_ids' => ['required', 'array', 'max:2000'], 'student_ids.*' => ['integer']]);
        $ids = Student::whereIn('id', $data['student_ids'])->pluck('id');
        $count = $this->fees->remind($ids);

        return back()->with('status', trans_choice('{0} No families were reminded. Families are reminded at most once a week, only about overdue fees, and only if a parent has an account.|{1} :count family reminded.|[2,*] :count families reminded.', $count));
    }

    public function payments(Request $request): View
    {
        $day = $request->query('day');
        $day = is_string($day) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) === 1 && strtotime($day) !== false ? $day : $this->fees->today();
        $payments = FeePayment::where('paid_on', $day)->with('student.activeEnrollment.section.grade', 'recordedBy.user')
            ->orderBy('receipt_number')->get();

        return view($request->boolean('print') ? 'school.fees.payments-print' : 'school.fees.payments', [
            'day' => $day,
            'dayLabel' => Carbon::parse($day)->translatedFormat('l, M j, Y'),
            'payments' => $payments,
            'byMethod' => $payments->whereNull('voided_at')->groupBy('method')->map(fn ($p) => (int) $p->sum('amount_birr')),
            'total' => (int) $payments->whereNull('voided_at')->sum('amount_birr'),
        ]);
    }

    public function saveInstructions(Request $request): RedirectResponse
    {
        $data = $request->validate(['fees_instructions' => ['nullable', 'string', 'max:'.self::INSTRUCTIONS_MAX]]);
        $school = $this->currentSchool->require();
        $school->update(['settings_json' => array_merge($school->settings_json ?? [], [
            'fees_instructions' => filled($data['fees_instructions'] ?? null) ? trim($data['fees_instructions']) : null,
        ])]);

        return back()->with('status', __('Saved. Families see this on their fees page.'));
    }
}

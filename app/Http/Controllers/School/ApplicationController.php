<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Section;
use App\Domains\Admissions\Admissions;
use App\Domains\Admissions\ApplicationStatus;
use App\Domains\Admissions\Models\AdmissionApplication;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admission applications for the office (Decision #119).
 */
class ApplicationController extends Controller
{
    public const INTRO_MAX = 1000;

    public function __construct(
        private readonly Admissions $admissions,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(Request $request): View
    {
        $status = ApplicationStatus::tryFrom((string) $request->query('status'));
        $gradeId = $request->integer('grade') ?: null;
        $school = $this->currentSchool->require();

        return view('school.applications.index', [
            'applications' => AdmissionApplication::with('grade')
                ->when($status !== null, fn ($q) => $q->where('status', $status), fn ($q) => $q->whereIn('status', [ApplicationStatus::Submitted, ApplicationStatus::Interview, ApplicationStatus::Waitlisted, ApplicationStatus::Accepted]))
                ->when($gradeId !== null, fn ($q) => $q->where('grade_id', $gradeId))
                ->orderByRaw('interview_at IS NULL')->orderBy('interview_at')->orderBy('created_at')
                ->paginate(50)->withQueryString(),
            'counts' => AdmissionApplication::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'status' => $status,
            'grades' => Grade::orderBy('sequence')->orderBy('grade_number')->get(),
            'gradeId' => $gradeId,
            'school' => $school,
            'open' => Admissions::isOpen($school),
            'intro' => $school->setting('applications_intro'),
        ]);
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'applications_open' => ['nullable', 'boolean'],
            'applications_intro' => ['nullable', 'string', 'max:'.self::INTRO_MAX],
        ]);
        $school = $this->currentSchool->require();
        $school->update(['settings_json' => array_merge($school->settings_json ?? [], [
            'applications_open' => (bool) ($data['applications_open'] ?? false),
            'applications_intro' => filled($data['applications_intro'] ?? null) ? trim($data['applications_intro']) : null,
        ])]);

        return back()->with('status', ($data['applications_open'] ?? false)
            ? __('Applications are open. Share the link with families.')
            : __('Applications are closed. The page tells families so.'));
    }

    public function show(AdmissionApplication $application): View
    {
        $application->load('grade', 'decidedBy.user', 'student');
        $year = AcademicYear::where('is_current', true)->first();

        return view('school.applications.show', [
            'application' => $application,
            'matches' => $this->admissions->possibleMatches($application),
            'sections' => $year === null ? collect() : Section::where('academic_year_id', $year->id)->where('grade_id', $application->grade_id)->with('grade')->withCount('activeEnrollments')->orderBy('name')->get(),
            'school' => $this->currentSchool->require(),
        ]);
    }

    public function interview(Request $request, AdmissionApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'interview_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'interview_note' => ['nullable', 'string', 'max:255'],
        ]);
        $at = $this->currentSchool->require()->parseLocal($data['interview_at']);
        if ($at === null || $at->isPast()) {
            throw ValidationException::withMessages(['interview_at' => __('Choose a time in the future.')]);
        }
        $this->admissions->interview($application, $at, filled($data['interview_note'] ?? null) ? trim($data['interview_note']) : null);

        return back()->with('status', __('Interview booked.').' '.$this->told($application));
    }

    public function decide(Request $request, AdmissionApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([ApplicationStatus::Accepted->value, ApplicationStatus::Waitlisted->value, ApplicationStatus::Declined->value])],
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);
        $this->admissions->decide($application, ApplicationStatus::from($data['status']), filled($data['decision_note'] ?? null) ? trim($data['decision_note']) : null);

        return back()->with('status', __('Decision saved.').' '.$this->told($application));
    }

    public function note(Request $request, AdmissionApplication $application): RedirectResponse
    {
        $data = $request->validate(['staff_note' => ['nullable', 'string', 'max:2000']]);
        $application->update(['staff_note' => filled($data['staff_note'] ?? null) ? trim($data['staff_note']) : null]);

        return back()->with('status', __('Note saved.'));
    }

    public function admit(Request $request, AdmissionApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'admission_number' => ['required', 'string', 'max:50'],
            'section_id' => ['nullable', 'integer'],
        ]);
        $application->load('grade');
        $section = isset($data['section_id']) ? Section::findOrFail((int) $data['section_id']) : null;
        $student = $this->admissions->admit($application, $data['admission_number'], $section);

        return redirect()->route('school.students.show', $student)->with('status', __(':student was admitted.', ['student' => $student->fullName()]));
    }

    private function told(AdmissionApplication $application): string
    {
        return filled($application->email)
            ? __('The family was emailed.')
            : __('The family gave no email: call them on :phone.', ['phone' => $application->phone]);
    }
}

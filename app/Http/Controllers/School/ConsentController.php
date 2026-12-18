<?php

namespace App\Http\Controllers\School;

use App\Domains\Communication\Models\ConsentRequest;
use App\Domains\Communication\Models\ConsentResponse;
use App\Domains\Communication\PermissionSlips;
use App\Domains\People\Health;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Permission slips for staff (Decision #104): send one to sections, follow
 * the answers, remind families, close it and print the list.
 */
class ConsentController extends Controller
{
    public function __construct(
        private readonly PermissionSlips $slips,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(): View
    {
        abort_unless($this->slips->available(), 403);
        $requests = $this->slips->visible()->with('sections.grade')->withCount([
            'responses as agreed_count' => fn ($q) => $q->where('agreed', true),
            'responses as declined_count' => fn ($q) => $q->where('agreed', false),
        ])->get();

        return view('school.consent.index', [
            'requests' => $requests,
            'totals' => $requests->mapWithKeys(fn (ConsentRequest $r) => [$r->id => $this->slips->students($r)->count()]),
            'sections' => $this->slips->sectionChoices(),
            'today' => $this->currentSchool->require()->today(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->slips->available(), 403);
        $today = $this->currentSchool->require()->today()->toDateString();
        $sections = $this->slips->sectionChoices();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'details' => ['required', 'string', 'max:2000'],
            'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'respond_by' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today, 'before_or_equal:event_date'],
            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => ['integer', Rule::in($sections->pluck('id')->all())],
        ], [], ['section_ids' => __('classes'), 'respond_by' => __('reply by'), 'event_date' => __('date of the trip or event')]);

        $consent = DB::transaction(function () use ($data, $sections) {
            $consent = ConsentRequest::create([
                'academic_year_id' => $sections->firstWhere('id', (int) $data['section_ids'][0])->academic_year_id,
                'title' => $data['title'],
                'details' => $data['details'],
                'event_date' => $data['event_date'],
                'respond_by' => $data['respond_by'],
                'created_by_membership_id' => $this->currentSchool->membership()->id,
            ]);
            $consent->sections()->sync(array_unique(array_map('intval', $data['section_ids'])));

            return $consent;
        });

        $count = $this->slips->notifyFamilies($consent);

        return redirect()->route('school.consent.show', $consent)
            ->with('status', trans_choice('{0} Permission slip sent. No students are enrolled in these classes yet.|{1} Permission slip sent to the family of :count student.|[2,*] Permission slip sent to the families of :count students.', $count));
    }

    public function show(ConsentRequest $consent, Health $health): View
    {
        abort_unless($this->slips->canFollow($consent), 403);
        $consent->load(['sections.grade', 'createdBy.user']);
        $students = $this->slips->students($consent)->load('activeEnrollment.section.grade');
        $responses = ConsentResponse::where('consent_request_id', $consent->id)->with('respondedBy')->get()->keyBy('student_id');

        return view('school.consent.show', [
            'consent' => $consent,
            'students' => $students,
            'responses' => $responses,
            'health' => $health->alerts($students->pluck('id')),
            'today' => $this->currentSchool->require()->today(),
            'waiting' => $students->reject(fn ($s) => $responses->has($s->id))->count(),
        ]);
    }

    public function remind(ConsentRequest $consent): RedirectResponse
    {
        abort_unless($this->slips->canFollow($consent), 403);
        $school = $this->currentSchool->require();

        if (! $consent->isOpen($school->today())) {
            return back()->withErrors(['remind' => __('This permission slip is closed.')]);
        }
        if ($consent->reminded_at !== null && $school->local($consent->reminded_at, 'Y-m-d') === $school->today()->toDateString()) {
            return back()->withErrors(['remind' => __('Families were already reminded today.')]);
        }

        $answered = ConsentResponse::where('consent_request_id', $consent->id)->pluck('student_id');
        $waiting = $this->slips->students($consent)->pluck('id')->diff($answered)->values();
        $this->slips->notifyFamilies($consent, $waiting, reminder: true);
        $consent->update(['reminded_at' => now()]);

        return back()->with('status', trans_choice('{0} Everyone has answered.|{1} Reminder sent to the family of :count student.|[2,*] Reminder sent to the families of :count students.', $waiting->count()));
    }

    public function close(ConsentRequest $consent): RedirectResponse
    {
        abort_unless($this->slips->canFollow($consent), 403);
        $consent->update(['closed' => ! $consent->closed]);

        return back()->with('status', $consent->closed ? __('Closed. Families can no longer answer.') : __('Opened again. Families can answer until the reply date.'));
    }

    public function print(ConsentRequest $consent, Health $health): View
    {
        abort_unless($this->slips->canFollow($consent), 403);
        $consent->load('sections.grade');
        $students = $this->slips->students($consent)->load('activeEnrollment.section.grade');

        return view('school.print.consent', [
            'consent' => $consent,
            'students' => $students,
            'responses' => ConsentResponse::where('consent_request_id', $consent->id)->with('respondedBy')->get()->keyBy('student_id'),
            'health' => $health->alerts($students->pluck('id')),
        ]);
    }
}

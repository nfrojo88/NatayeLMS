<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\People\Behaviour;
use App\Domains\People\Enums\BehaviourCategory;
use App\Domains\People\Enums\BehaviourKind;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * A student's behaviour notes for staff (Decision #101).
 */
class BehaviourController extends Controller
{
    public function __construct(
        private readonly Behaviour $behaviour,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(Student $student): View
    {
        abort_unless($this->behaviour->canView($student), 403);

        $notes = BehaviourNote::where('student_id', $student->id)
            ->with(['writtenBy.user', 'offering.subject'])
            ->orderByDesc('noted_on')->orderByDesc('id')
            ->paginate(30);

        return view('school.behaviour.student', [
            'student' => $student->loadMissing('activeEnrollment.section.grade'),
            'notes' => $notes,
            'behaviour' => $this->behaviour,
            'canRecord' => $this->behaviour->canRecord($student),
            'today' => $this->currentSchool->require()->today(),
            'kinds' => BehaviourKind::cases(),
            'categories' => BehaviourCategory::cases(),
            'totals' => BehaviourNote::where('student_id', $student->id)
                ->selectRaw('kind, count(*) as total')->groupBy('kind')->toBase()->pluck('total', 'kind'),
        ]);
    }

    public function store(Request $request, Student $student): RedirectResponse
    {
        abort_unless($this->behaviour->canRecord($student), 403);

        $note = $this->behaviour->record($student, self::validated($request, $this->currentSchool));

        return redirect()->route('school.students.behaviour', $student)
            ->with('status', $note->shared_with_family ? __('Note saved and shared with the family.') : __('Note saved. Only staff can see it.'));
    }

    public function destroy(Student $student, BehaviourNote $note): RedirectResponse
    {
        abort_unless($note->student_id === $student->id, 404);
        abort_unless($this->behaviour->canRemove($note), 403);

        $note->delete();

        return back()->with('status', __('Note deleted.'));
    }

    /**
     * @return array{kind: string, category: string, noted_on: string, note: string, shared_with_family: bool}
     */
    public static function validated(Request $request, CurrentSchool $currentSchool, array $extra = []): array
    {
        $today = $currentSchool->require()->today();

        $data = $request->validate($extra + [
            'kind' => ['required', Rule::enum(BehaviourKind::class)],
            'category' => ['required', Rule::enum(BehaviourCategory::class)],
            'noted_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today->toDateString(), 'after_or_equal:'.$today->subDays(60)->toDateString()],
            'note' => ['required', 'string', 'max:'.BehaviourNote::MAX_LENGTH],
            'shared_with_family' => ['boolean'],
        ], [], ['noted_on' => __('day'), 'shared_with_family' => __('share with the family')]);

        $data['shared_with_family'] = $request->boolean('shared_with_family');

        return $data;
    }
}

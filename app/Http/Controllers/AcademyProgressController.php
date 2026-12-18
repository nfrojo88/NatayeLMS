<?php

namespace App\Http\Controllers;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Models\AcademyQuestion;
use App\Domains\Academy\Practice;
use App\Domains\Academy\Progress;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * "My progress" and "My mistakes" in Nataye Academy (Decision #114).
 * Parents see the progress of children whose link allows academic access;
 * only the student reviews their own mistakes.
 */
class AcademyProgressController extends Controller
{
    public const MISTAKES_SHOWN = 20;

    public function __construct(
        private readonly Progress $progress,
        private readonly Practice $practice,
        private readonly Academy $academy,
        private readonly CurrentSchool $currentSchool,
        private readonly GuardianAccess $guardians,
    ) {}

    public function index(Request $request): View
    {
        $children = $this->children($request->user());
        $viewer = $request->user();
        $student = $viewer;
        if ($this->guardians->isParent() && $children->isNotEmpty()) {
            $student = $request->filled('child')
                ? ($children->firstWhere('id', (int) $request->query('child')) ?? abort(404))
                : $children->first();
        } elseif ($request->filled('child')) {
            abort(404);
        }
        $own = $student->id === $viewer->id;

        return view('academy.progress', [
            ...$this->progress->summary($student),
            'student' => $student,
            'own' => $own,
            'children' => $children,
            'mistakes' => $own ? $this->progress->mistakes($student)->count() : null,
            'subscription' => $this->academy->subscriptionFor($student, $this->currentSchool->require()),
            'weakBelow' => Progress::WEAK_BELOW,
        ]);
    }

    public function mistakes(Request $request): View
    {
        $mistakes = $this->progress->mistakes($request->user());
        $checked = $request->session()->get('checked');
        $school = $this->currentSchool->require();

        return view('academy.mistakes', [
            'mistakes' => $mistakes->take(self::MISTAKES_SHOWN),
            'total' => $mistakes->count(),
            'checked' => $checked,
            'checkedQuestion' => $checked ? AcademyQuestion::with('set')->find($checked['id']) : null,
            'locked' => $mistakes->reject(fn (AcademyQuestion $q) => $this->practice->canOpen($request->user(), $school, $q->set))->pluck('id'),
        ]);
    }

    public function retry(Request $request, AcademyQuestion $question): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->progress->mistakes($user)->contains('id', $question->id), 404);
        $question->load('set');
        if (! $this->practice->canOpen($user, $this->currentSchool->require(), $question->set)) {
            return redirect()->route('academy.subscribe')->with('status', __('Subscribe to Nataye Academy to practise “:set”.', ['set' => $question->set->title]));
        }
        $data = $request->validate(['chosen' => ['required', 'integer', 'min:0', 'max:'.(count($question->options) - 1)]], [
            'chosen.required' => __('Choose one of the answers.'),
        ]);
        $retry = $this->progress->retry($user, $question, (int) $data['chosen']);

        return redirect()->route('academy.mistakes')->with('checked', ['id' => $question->id, 'correct' => $retry->is_correct, 'chosen' => $retry->chosen_option]);
    }

    /**
     * Children with their own login whose link lets this parent see schoolwork.
     *
     * @return Collection<int, User>
     */
    private function children(User $user): Collection
    {
        $ids = $this->guardians->links($user)->filter(fn (StudentGuardian $link) => $link->can_view_academic)
            ->map(fn (StudentGuardian $link) => $link->student->user_id)->filter()->values();

        return User::whereIn('id', $ids)->orderBy('name')->get();
    }
}

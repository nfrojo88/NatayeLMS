<?php

namespace App\Http\Controllers\School\Assessment;

use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\Grading\Enums\ConductGrade;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Grading\Models\ReportCardComment;
use App\Domains\People\Behaviour;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The class teacher's conduct grade and comment for each student's term
 * report card (Decision #94). Written by the section's homeroom teacher or
 * by staff who manage report cards; locked once the card is published.
 */
class ReportCardCommentController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function edit(Request $request, Section $section): View
    {
        $this->authorizeFor($request, $section);

        $terms = Term::where('academic_year_id', $section->academic_year_id)->orderBy('start_date')->get();
        $today = $this->currentSchool->require()->today()->toDateString();
        $term = $terms->firstWhere('id', $request->integer('term_id'))
            ?? $terms->first(fn (Term $t) => $t->start_date->toDateString() <= $today && $t->end_date->toDateString() >= $today)
            ?? $terms->first();

        $students = $this->students($section);
        $comments = $term === null ? collect() : ReportCardComment::where('term_id', $term->id)
            ->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');
        $cards = $term === null ? collect() : ReportCard::where('term_id', $term->id)
            ->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');

        return view('school.report-cards.comments', [
            'section' => $section->loadMissing('grade', 'homeroomTeacher.user'),
            'terms' => $terms,
            'term' => $term,
            'students' => $students,
            'comments' => $comments,
            'cards' => $cards,
            'grades' => ConductGrade::cases(),
            // Behaviour notes this term, to help choose the conduct grade (Decision #101).
            'behaviour' => $term === null ? collect() : app(Behaviour::class)->counts($students->pluck('id'), $term->start_date, $term->end_date),
            'canManageCards' => $request->user()->can('report_cards.manage'),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $this->authorizeFor($request, $section);

        $data = $request->validate([
            'term_id' => ['required', 'integer'],
            'rows' => ['array'],
            'rows.*.conduct' => ['nullable', Rule::enum(ConductGrade::class)],
            'rows.*.comment' => ['nullable', 'string', 'max:'.ReportCardComment::MAX_LENGTH],
        ], [], ['rows.*.comment' => __('comment')]);

        $term = Term::where('academic_year_id', $section->academic_year_id)->findOrFail($data['term_id']);
        $studentIds = $this->students($section)->pluck('id');
        $published = ReportCard::where('term_id', $term->id)->whereIn('student_id', $studentIds)
            ->where('status', ReportCardStatus::Published)->pluck('student_id');
        $membershipId = $this->currentSchool->membership()->id;
        $saved = 0;

        DB::transaction(function () use ($data, $term, $studentIds, $published, $membershipId, &$saved) {
            foreach ($data['rows'] ?? [] as $studentId => $row) {
                $studentId = (int) $studentId;
                if (! $studentIds->contains($studentId) || $published->contains($studentId)) {
                    continue;
                }

                $conduct = $row['conduct'] ?? null;
                $comment = trim((string) ($row['comment'] ?? ''));
                $existing = ReportCardComment::where('student_id', $studentId)->where('term_id', $term->id)->first();

                if (($conduct === null || $conduct === '') && $comment === '') {
                    $existing?->delete();

                    continue;
                }

                $values = ['conduct' => $conduct ?: null, 'comment' => $comment === '' ? null : $comment];
                $existing ??= new ReportCardComment(['student_id' => $studentId, 'term_id' => $term->id]);

                if ($existing->exists && $existing->conduct?->value === $values['conduct'] && $existing->comment === $values['comment']) {
                    continue;
                }

                $existing->fill($values + ['written_by_membership_id' => $membershipId])->save();
                $saved++;
            }
        });

        return redirect()->route('school.report-comments.edit', [$section, 'term_id' => $term->id])
            ->with('status', trans_choice(':count comment saved.|:count comments saved.', $saved, ['count' => $saved]));
    }

    private function authorizeFor(Request $request, Section $section): void
    {
        $homeroom = $section->homeroom_membership_id !== null
            && $section->homeroom_membership_id === $this->currentSchool->membership()?->id;

        abort_unless($homeroom || $request->user()->can('report_cards.manage'), 403);
    }

    /**
     * @return Collection<int, Student>
     */
    private function students(Section $section): Collection
    {
        return $section->activeEnrollments()->with('student')->get()->pluck('student')->filter()
            ->sortBy(fn ($s) => [$s->first_name, $s->last_name])->values();
    }
}

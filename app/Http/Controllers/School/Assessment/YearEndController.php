<?php

namespace App\Http\Controllers\School\Assessment;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Grading\Enums\YearEndOutcome;
use App\Domains\Grading\Models\YearEndDecision;
use App\Domains\Grading\YearResults;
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
 * Year-end results and promotion decisions for a section (Decision #96).
 */
class YearEndController extends Controller
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly YearResults $results,
    ) {}

    public function index(Request $request): View
    {
        $year = AcademicYear::where('is_current', true)->first();
        $sections = $year === null ? collect() : Section::where('academic_year_id', $year->id)->with('grade')->get()
            ->sortBy(fn (Section $s) => [$s->grade->sequence ?? 0, $s->name])->values();
        $section = $sections->firstWhere('id', $request->integer('section_id'));
        $passMark = YearResults::passMark($this->currentSchool->require());

        $data = ['terms' => collect(), 'rows' => collect()];
        $students = collect();
        $decisions = collect();

        if ($section !== null) {
            $students = $this->students($section);
            $data = $this->results->forSection($section, $passMark, $students->pluck('id'));
            $decisions = YearEndDecision::where('academic_year_id', $section->academic_year_id)
                ->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');
        }

        return view('school.year-end.index', [
            'year' => $year,
            'sections' => $sections,
            'section' => $section,
            'students' => $students,
            'terms' => $data['terms'],
            'rows' => $data['rows'],
            'decisions' => $decisions,
            'passMark' => $passMark,
            'outcomes' => YearEndOutcome::cases(),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['array'],
            'rows.*.outcome' => ['nullable', Rule::enum(YearEndOutcome::class)],
            'rows.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $choices = collect($data['rows'] ?? [])->map(fn ($row) => [
            'outcome' => ($row['outcome'] ?? '') ?: null,
            'note' => trim((string) ($row['note'] ?? '')) ?: null,
        ]);

        $count = $this->save($section, $choices);

        return $this->back($section, trans_choice(':count decision saved.|:count decisions saved.', $count, ['count' => $count]));
    }

    /**
     * Records the suggested outcome for every student who has none yet and
     * results in every term.
     */
    public function accept(Section $section): RedirectResponse
    {
        $students = $this->students($section);
        $rows = $this->results->forSection($section, YearResults::passMark($this->currentSchool->require()), $students->pluck('id'))['rows'];
        $decided = YearEndDecision::where('academic_year_id', $section->academic_year_id)
            ->whereIn('student_id', $students->pluck('id'))->pluck('student_id');

        $choices = $rows->reject(fn ($row, $studentId) => $row['suggested'] === null || $decided->contains($studentId))
            ->map(fn ($row) => ['outcome' => $row['suggested']->value, 'note' => null]);

        $count = $this->save($section, $choices);

        return $this->back($section, trans_choice(':count decision saved.|:count decisions saved.', $count, ['count' => $count]));
    }

    /**
     * @param  Collection<int|string, array{outcome: string|null, note: string|null}>  $choices  keyed by student id
     */
    private function save(Section $section, Collection $choices): int
    {
        $students = $this->students($section)->pluck('id');
        $rows = $this->results->forSection($section, YearResults::passMark($this->currentSchool->require()), $students)['rows'];
        $membershipId = $this->currentSchool->membership()->id;
        $saved = 0;

        DB::transaction(function () use ($section, $choices, $students, $rows, $membershipId, &$saved) {
            foreach ($choices as $studentId => $choice) {
                $studentId = (int) $studentId;
                if (! $students->contains($studentId)) {
                    continue;
                }

                $existing = YearEndDecision::where('student_id', $studentId)->where('academic_year_id', $section->academic_year_id)->first();

                if ($choice['outcome'] === null) {
                    if ($existing !== null) {
                        $existing->delete();
                        $saved++;
                    }

                    continue;
                }

                if ($existing !== null && $existing->outcome->value === $choice['outcome'] && $existing->note === $choice['note']) {
                    continue;
                }

                $existing ??= new YearEndDecision(['student_id' => $studentId, 'academic_year_id' => $section->academic_year_id]);
                $existing->fill([
                    'section_id' => $section->id,
                    'outcome' => $choice['outcome'],
                    'note' => $choice['note'],
                    'average' => $rows->get($studentId)['average'] ?? null,
                    'decided_by_membership_id' => $membershipId,
                ])->save();
                $saved++;
            }
        });

        return $saved;
    }

    private function back(Section $section, string $status): RedirectResponse
    {
        return redirect()->route('school.year-end.index', ['section_id' => $section->id])->with('status', $status);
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

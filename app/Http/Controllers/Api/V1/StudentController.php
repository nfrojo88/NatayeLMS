<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academics\Agenda;
use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assessments\TestSchedule;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentGrade;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\Learning\Actions\RecordLessonProgress;
use App\Domains\Learning\ClassDiary;
use App\Domains\Learning\Models\ClassDiaryEntry;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\LearningResource;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonProgress;
use App\Domains\Learning\Models\LiveLesson;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Timetable\Cover;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Domains\Timetable\WeekTimetable;
use App\Domains\Video\Models\VideoWatchProgress;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Learn\LearnController;
use App\Http\Controllers\Learn\WorkController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * The student's own learning, for the mobile app. Same rules as the web
 * pages: only published courses the student is enrolled in, only visible
 * lessons, only released grades and published results.
 */
class StudentController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function courses(): JsonResponse
    {
        $student = $this->student();

        return response()->json(['data' => LearnController::coursesWithProgress($student)->map(fn (array $row) => [
            'id' => $row['course']->id,
            'title' => $row['course']->title,
            'subject' => $row['course']->subject?->name,
            'lessons_total' => $row['total'],
            'lessons_completed' => $row['completed'],
            'percent' => $row['percent'],
            'next_lesson_id' => $row['next']?->id,
        ])->values()]);
    }

    public function course(Course $course): JsonResponse
    {
        $student = $this->student();
        abort_unless(LearnController::canStudy($student, $course), 404);

        $lessons = LearnController::visibleLessons($course);
        $progress = $this->lessonProgress($student, $lessons);

        return response()->json(['data' => [
            'id' => $course->id,
            'title' => $course->title,
            'description' => $course->description,
            'modules' => $lessons->groupBy('module_id')->map(fn (Collection $items) => [
                'id' => $items->first()->module->id,
                'title' => $items->first()->module->title,
                'lessons' => $items->map(fn (Lesson $l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'content_type' => $l->content_type?->value,
                    'estimated_minutes' => $l->estimated_minutes,
                    'status' => $progress->get($l->id)?->status?->value ?? 'not_started',
                ])->values(),
            ])->values(),
        ]]);
    }

    public function lesson(Lesson $lesson, RecordLessonProgress $record): JsonResponse
    {
        $student = $this->student();
        $this->ensureVisible($student, $lesson);

        $progress = $record->opened($lesson, $student);
        $lesson->load(['resources', 'video']);
        $video = $lesson->video?->isPublished() ? $lesson->video : null;

        return response()->json(['data' => [
            'id' => $lesson->id,
            'course_id' => $lesson->module->course_id,
            'title' => $lesson->title,
            'content_type' => $lesson->content_type?->value,
            'content_markdown' => $lesson->content_body,
            'content_html' => filled($lesson->content_body) ? (string) $lesson->bodyHtml() : null,
            'external_url' => $lesson->external_url,
            'estimated_minutes' => $lesson->estimated_minutes,
            'status' => $progress->status?->value,
            'resources' => $lesson->resources->map(fn (LearningResource $r) => [
                'id' => $r->id,
                'title' => $r->title,
                'size' => $r->humanSize(),
                'download_url' => route('api.v1.resources.download', $r),
            ])->values(),
            'video' => $video ? VideoController::present($video, VideoWatchProgress::where('video_id', $video->id)->where('user_id', $student->user_id)->first()) : null,
        ]]);
    }

    public function complete(Lesson $lesson, RecordLessonProgress $record): JsonResponse
    {
        $student = $this->student();
        $this->ensureVisible($student, $lesson);

        $progress = $record->completed($lesson, $student);

        return response()->json(['data' => ['lesson_id' => $lesson->id, 'status' => $progress->status?->value]]);
    }

    public function assignments(): JsonResponse
    {
        $student = $this->student();
        $school = $this->currentSchool->require();

        $assignments = WorkController::assignmentsFor($student)
            ->with(['offering.subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)->with('grade')])
            ->orderByRaw('due_at is null, due_at')
            ->get();

        return response()->json(['data' => $assignments->map(function (Assignment $a) {
            $latest = $a->submissions->sortByDesc('attempt_number')->first();
            $grade = $latest?->grade?->released_at ? $latest->grade : null;

            return [
                'id' => $a->id,
                'title' => $a->title,
                'subject' => $a->offering?->subject?->name,
                'instructions' => $a->instructions,
                'due_at' => $a->due_at?->toIso8601String(),
                'max_score' => $a->max_score,
                'status' => $a->status->value,
                'submitted' => $latest !== null,
                'attempts_used' => $a->submissions->count(),
                'max_attempts' => $a->max_attempts,
                'score' => $grade?->score,
                'feedback' => $grade?->feedback,
            ];
        })->values(), 'timezone' => $school->tz()]);
    }

    public function results(): JsonResponse
    {
        return response()->json(['data' => self::academicSummary($this->student())]);
    }

    /**
     * Published results, published marks, released grades and report cards.
     *
     * @return array<string, mixed>
     */
    public static function academicSummary(Student $student): array
    {
        return [
            'subject_results' => StudentSubjectResult::where('student_id', $student->id)
                ->where('status', ResultStatus::Published)
                ->with(['offering.subject', 'term'])
                ->get()
                ->sortBy([['term.start_date', 'desc'], ['offering.subject.name', 'asc']])
                ->map(fn (StudentSubjectResult $r) => [
                    'term' => $r->term?->name,
                    'subject' => $r->offering?->subject?->name,
                    'percentage' => $r->percentage,
                    'grade' => $r->grade_label,
                    'remark' => $r->teacher_remark,
                ])->values(),
            'assessment_marks' => AssessmentMark::where('student_id', $student->id)
                ->whereHas('assessment', fn (Builder $q) => $q->where('status', AssessmentStatus::Published))
                ->with('assessment.offering.subject')
                ->get()
                ->sortByDesc('assessment.scheduled_at')
                ->map(fn (AssessmentMark $m) => [
                    'assessment' => $m->assessment->title,
                    'subject' => $m->assessment->offering?->subject?->name,
                    'score' => $m->is_absent ? null : $m->score,
                    'max_score' => $m->assessment->max_score,
                    'absent' => (bool) $m->is_absent,
                ])->values(),
            'assignment_grades' => AssignmentGrade::whereNotNull('released_at')
                ->whereHas('submission', fn (Builder $q) => $q->where('student_id', $student->id))
                ->with('submission.assignment.offering.subject')
                ->latest('released_at')
                ->get()
                ->map(fn (AssignmentGrade $g) => [
                    'assignment' => $g->submission->assignment->title,
                    'subject' => $g->submission->assignment->offering?->subject?->name,
                    'score' => $g->score,
                    'max_score' => $g->submission->assignment->max_score,
                    'feedback' => $g->feedback,
                ])->values(),
            'report_cards' => ReportCard::where('student_id', $student->id)
                ->where('status', ReportCardStatus::Published)
                ->with('term')
                ->latest('published_at')
                ->get()
                ->map(fn (ReportCard $c) => [
                    'id' => $c->id,
                    'term' => $c->term?->name,
                    'published_at' => $c->published_at?->toIso8601String(),
                ])->values(),
        ];
    }

    /**
     * The class diary of the last 14 days (Decision #92).
     */
    public function diary(ClassDiary $diary): JsonResponse
    {
        return response()->json(['data' => $diary->forStudent($this->student())->map(fn (ClassDiaryEntry $e) => ClassDiary::json($e))->values()]);
    }

    public function agenda(Agenda $agenda): JsonResponse
    {
        $student = $this->student();

        return response()->json(self::agendaJson($agenda, $this->currentSchool->require(), $student, true, join: true));
    }

    /**
     * Today's classes and work due soon (Decision #79). Work is left out for
     * guardians without academic access.
     *
     * @return array<string, mixed>
     */
    public static function agendaJson(Agenda $agenda, School $school, Student $student, bool $withWork, bool $join = false): array
    {
        $today = $agenda->studentToday($school, $student);

        return ['data' => [
            'date' => $school->today()->toDateString(),
            'no_classes' => $today['noClasses']?->title,
            'periods' => $today['periods']->map(fn ($p) => [
                'starts_at' => substr((string) $p->starts_at, 0, 5),
                'ends_at' => substr((string) $p->ends_at, 0, 5),
                'subject' => $p->subject->name,
                'room' => $p->room,
            ])->values(),
            'due' => $withWork ? $agenda->studentDue($student)->map(fn (array $item) => [
                'kind' => $item['kind'],
                'id' => $item['id'],
                'title' => $item['title'],
                'subject' => $item['subject'],
                'due_at' => $item['due']?->toIso8601String(),
                'overdue' => $item['overdue'],
            ])->values() : null,
            'tests' => $withWork ? app(TestSchedule::class)->forStudent($student, $school)->map(fn ($a) => TestSchedule::json($a))->values() : null,
            // The meeting link only for the student, and only when it is time to join (Decision #82).
            'live_lessons' => $agenda->studentLive($student)->map(fn (LiveLesson $lesson) => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'subject' => $lesson->offering->subject->name,
                'starts_at' => $lesson->starts_at->toIso8601String(),
                'ends_at' => $lesson->ends_at->toIso8601String(),
                'mode' => $lesson->mode->value,
                'location' => $lesson->location,
                'notes' => $lesson->notes,
                'cancelled' => $lesson->isCancelled(),
                'join_url' => $join && $lesson->canJoin() ? $lesson->meeting_url : null,
            ])->values(),
        ]];
    }

    public function timetable(WeekTimetable $timetable): JsonResponse
    {
        return response()->json(self::timetableJson($timetable, $this->currentSchool->require(), $timetable->forStudent($this->student())));
    }

    /**
     * This week's timetable as JSON, shared with the family endpoint.
     *
     * @param  Collection<int, TimetableEntry>  $entries
     * @return array<string, mixed>
     */
    public static function timetableJson(WeekTimetable $timetable, School $school, Collection $entries): array
    {
        return [
            // Periods whose teacher is away carry the cover teacher (Decision #102).
            'data' => collect(app(Cover::class)->annotateClassWeek($timetable->week($school, $entries)))->map(fn (array $day) => [
                'day_of_week' => $day['day'],
                'day' => $day['name'],
                'date' => $day['date']->toDateString(),
                'today' => $day['today'],
                'no_classes' => $day['noClasses']?->title,
                'periods' => $day['periods']->map(fn ($p) => [
                    'starts_at' => substr((string) $p->starts_at, 0, 5),
                    'ends_at' => substr((string) $p->ends_at, 0, 5),
                    'subject' => $p->subject->name,
                    'teacher' => $p->teacher?->user->name,
                    'room' => $p->room,
                    'teacher_away' => array_key_exists($p->id, $day['away']),
                    'cover_teacher' => $day['away'][$p->id] ?? null,
                ])->values(),
            ])->values(),
        ];
    }

    private function student(): Student
    {
        $membership = $this->currentSchool->membership();
        abort_unless($membership?->hasRole(SystemRoles::STUDENT), 403, __('Only students can use this.'));

        return Student::where('user_id', $membership->user_id)->first() ?? abort(403, __('Your account is not linked to a student record.'));
    }

    private function ensureVisible(Student $student, Lesson $lesson): void
    {
        $course = $lesson->module->course;
        abort_unless(LearnController::canStudy($student, $course), 404);
        abort_unless(LearnController::visibleLessons($course)->contains('id', $lesson->id), 404);
    }

    /**
     * @param  Collection<int, Lesson>  $lessons
     * @return Collection<int, LessonProgress>
     */
    private function lessonProgress(Student $student, Collection $lessons): Collection
    {
        return LessonProgress::where('student_id', $student->id)->whereIn('lesson_id', $lessons->pluck('id'))->get()->keyBy('lesson_id');
    }
}

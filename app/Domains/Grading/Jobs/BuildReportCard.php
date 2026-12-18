<?php

namespace App\Domains\Grading\Jobs;

use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\GradingScale;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Grading\Models\ReportCardComment;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\Grading\Models\YearEndDecision;
use App\Domains\Grading\SectionRanking;
use App\Domains\Grading\YearResults;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Fills a report card from the student's published results for the term,
 * with attendance totals, and stores it as a PDF on the private disk.
 */
class BuildReportCard implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(public readonly int $reportCardId, public readonly int $schoolId) {}

    public function handle(CurrentSchool $currentSchool): void
    {
        $school = School::findOrFail($this->schoolId);

        $currentSchool->run($school, function () use ($school) {
            $card = ReportCard::with(['student', 'term', 'academicYear', 'section.grade', 'section.homeroomTeacher.user'])->findOrFail($this->reportCardId);

            try {
                $this->build($school, $card);
            } catch (Throwable $e) {
                $card->update(['status' => ReportCardStatus::Failed, 'summary_json' => ['error' => 'The report card could not be generated.']]);
                report($e);
            }
        });
    }

    private function build(School $school, ReportCard $card): void
    {
        $results = StudentSubjectResult::where('student_id', $card->student_id)
            ->where('term_id', $card->term_id)
            ->where('status', ResultStatus::Published)
            ->with('offering.subject')
            ->get()
            ->sortBy('offering.subject.name')
            ->values();

        if ($results->isEmpty()) {
            $card->update(['status' => ReportCardStatus::Failed, 'summary_json' => ['error' => 'No published results for this term yet.']]);

            return;
        }

        $attendance = AttendanceRecord::where('student_id', $card->student_id)
            ->whereHas('session', fn ($q) => $q
                ->whereBetween('attendance_date', [$card->term->start_date, $card->term->end_date])
                ->where('status', '!=', AttendanceSessionStatus::Draft))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status');

        $average = round((float) $results->avg(fn (StudentSubjectResult $r) => (float) $r->percentage), 2);
        $scale = GradingScale::default();
        $summary = [
            'subjects' => $results->count(),
            'average' => $average,
            'average_grade' => $scale?->bandFor($average)?->label,
            'attendance' => $attendance->all(),
        ];

        // The class teacher's conduct grade and comment (Decision #94).
        $comment = ReportCardComment::where('student_id', $card->student_id)->where('term_id', $card->term_id)->first();
        $summary['conduct'] = $comment?->conduct?->value;
        $summary['comment'] = $comment?->comment;
        $summary['class_teacher'] = $card->section?->homeroomTeacher?->user?->name;

        // The year on the last term's card (Decision #96).
        $lastTermId = $card->term->newQuery()->where('academic_year_id', $card->academic_year_id)->orderByDesc('start_date')->value('id');
        if ($card->section !== null && $lastTermId === $card->term_id) {
            $year = app(YearResults::class)->forSection($card->section, YearResults::passMark($school), [$card->student_id]);
            $row = $year['rows']->get($card->student_id);
            $summary['year'] = [
                'terms' => $year['terms']->map(fn ($t) => ['name' => $t->name, 'average' => $row['terms'][$t->id]])->values()->all(),
                'average' => $row['average'],
                'outcome' => YearEndDecision::where('student_id', $card->student_id)->where('academic_year_id', $card->academic_year_id)->first()?->outcome?->value,
            ];
        }

        // Rank in class, where the school shows it (Decision #95).
        if ($school->setting('report_card_rank') && $card->section !== null) {
            $ranking = app(SectionRanking::class)->forTerm($card->section, $card->term);
            $summary['rank'] = $ranking->get($card->student_id)['rank'] ?? null;
            $summary['ranked_of'] = $ranking->count();
        }

        DB::transaction(function () use ($card, $results, $summary) {
            $card->items()->delete();

            foreach ($results as $result) {
                $card->items()->create([
                    'subject_id' => $result->offering->subject_id,
                    'score' => $result->percentage,
                    'grade_label' => $result->grade_label,
                    'remark' => $result->teacher_remark,
                ]);
            }

            $card->update(['summary_json' => $summary]);
        });

        $pdf = Pdf::loadView('pdf.report-card', [
            'school' => $school,
            'card' => $card->load('items.subject'),
            'summary' => $summary,
            'scale' => $scale,
        ])->setPaper('a4')->output();

        $old = $card->storage_key;
        $path = "schools/{$school->id}/report-cards/{$card->term_id}/".Str::uuid().'.pdf';
        Storage::disk(ReportCard::DISK)->put($path, $pdf);

        $card->update(['storage_key' => $path, 'status' => ReportCardStatus::Ready, 'generated_at' => now()]);

        if ($old !== null && $old !== $path) {
            Storage::disk(ReportCard::DISK)->delete($old);
        }
    }
}

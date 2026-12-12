<?php

namespace App\Domains\Grading\Actions;

use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Jobs\BuildReportCard;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Report cards for a section and term, built from published results only.
 * PDFs are made by a queued job; published cards are not regenerated.
 */
class GenerateReportCards
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    /**
     * @return array{queued: int, skipped: int}
     */
    public function handle(Term $term, Section $section): array
    {
        if ($section->academic_year_id !== $term->academic_year_id) {
            throw ValidationException::withMessages(['section_id' => __('Choose a section of the same academic year as the term.')]);
        }

        $studentIds = $section->activeEnrollments()->pluck('student_id')->unique();

        if ($studentIds->isEmpty()) {
            throw ValidationException::withMessages(['section_id' => __('No students are enrolled in this section.')]);
        }

        $schoolId = $this->currentSchool->require()->id;
        $queued = 0;
        $skipped = 0;

        DB::transaction(function () use ($term, $section, $studentIds, $schoolId, &$queued, &$skipped) {
            foreach ($studentIds as $studentId) {
                $card = ReportCard::firstOrNew(['student_id' => $studentId, 'term_id' => $term->id]);

                if ($card->status === ReportCardStatus::Published) {
                    $skipped++;

                    continue;
                }

                $card->fill([
                    'academic_year_id' => $term->academic_year_id,
                    'section_id' => $section->id,
                    'status' => ReportCardStatus::Generating,
                ])->save();

                BuildReportCard::dispatch($card->id, $schoolId)->afterCommit();
                $queued++;
            }
        });

        return ['queued' => $queued, 'skipped' => $skipped];
    }

    public function publish(Term $term, Section $section): int
    {
        $cards = ReportCard::where('term_id', $term->id)
            ->where('section_id', $section->id)
            ->where('status', ReportCardStatus::Ready)
            ->get();

        if ($cards->isEmpty()) {
            throw ValidationException::withMessages(['section_id' => __('There are no ready report cards to publish.')]);
        }

        $cards->each(fn (ReportCard $card) => $card->update(['status' => ReportCardStatus::Published, 'published_at' => now()]));

        $this->notify->handle(
            $cards->pluck('student_id'),
            SchoolNotification::KIND_RESULT,
            "Report card: {$term->name}",
            "Your {$term->name} report card is ready.",
            route('learn.results'),
            includeGuardians: true,
            guardianBody: "The {$term->name} report card is ready to download.",
        );

        return $cards->count();
    }
}

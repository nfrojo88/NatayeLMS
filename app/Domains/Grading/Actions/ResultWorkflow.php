<?php

namespace App\Domains\Grading\Actions;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Class results move together: draft → approved → published (Academic
 * Director / results.approve). Approved results can go back to draft.
 */
class ResultWorkflow
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    public function approve(ClassOffering $offering, Term $term): int
    {
        return $this->move($offering, $term, ResultStatus::Draft, ResultStatus::Approved, [
            'approved_by_membership_id' => $this->currentSchool->membership()?->id,
            'approved_at' => now(),
        ]);
    }

    public function returnToDraft(ClassOffering $offering, Term $term): int
    {
        return $this->move($offering, $term, ResultStatus::Approved, ResultStatus::Draft, [
            'approved_by_membership_id' => null,
            'approved_at' => null,
        ]);
    }

    public function publish(ClassOffering $offering, Term $term): int
    {
        $count = $this->move($offering, $term, ResultStatus::Approved, ResultStatus::Published, ['published_at' => now()]);

        $offering->loadMissing('subject');
        $this->notify->handle(
            $this->query($offering, $term)->pluck('student_id'),
            SchoolNotification::KIND_RESULT,
            "Results published: {$offering->subject->name}",
            "Your {$term->name} result for {$offering->subject->name} is available.",
            route('learn.results'),
            includeGuardians: true,
            guardianBody: "The {$term->name} result for {$offering->subject->name} is available.",
        );

        return $count;
    }

    /**
     * @param  array<int|string, string|null>  $remarks  keyed by result id
     */
    public function updateRemarks(ClassOffering $offering, Term $term, array $remarks): void
    {
        DB::transaction(function () use ($offering, $term, $remarks) {
            $results = $this->query($offering, $term)->get();

            if ($results->contains(fn (StudentSubjectResult $r) => $r->status !== ResultStatus::Draft)) {
                throw ValidationException::withMessages(['results' => __('Remarks can only be changed while results are drafts.')]);
            }

            foreach ($results as $result) {
                if (array_key_exists($result->id, $remarks)) {
                    $remark = trim((string) $remarks[$result->id]);
                    $result->update(['teacher_remark' => $remark === '' ? null : mb_substr($remark, 0, 255)]);
                }
            }
        });
    }

    /**
     * @return Builder<StudentSubjectResult>
     */
    private function query(ClassOffering $offering, Term $term): Builder
    {
        return StudentSubjectResult::where('class_offering_id', $offering->id)->where('term_id', $term->id);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function move(ClassOffering $offering, Term $term, ResultStatus $from, ResultStatus $to, array $extra): int
    {
        return DB::transaction(function () use ($offering, $term, $from, $to, $extra) {
            $results = $this->query($offering, $term)->lockForUpdate()->get();

            if ($results->isEmpty()) {
                throw ValidationException::withMessages(['results' => __('Calculate the results first.')]);
            }

            if ($results->contains(fn (StudentSubjectResult $r) => $r->status !== $from)) {
                throw ValidationException::withMessages(['results' => __('Only :from results can become :to.', ['from' => $from->label(), 'to' => $to->label()])]);
            }

            $results->each(fn (StudentSubjectResult $r) => $r->update(['status' => $to] + $extra));

            return $results->count();
        });
    }
}

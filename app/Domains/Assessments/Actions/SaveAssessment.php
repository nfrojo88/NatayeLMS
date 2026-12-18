<?php

namespace App\Domains\Assessments\Actions;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Assessments\Enums\AssessmentDelivery;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Grading\Actions\ResultsLock;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Validation\ValidationException;

/**
 * Create or update an assessment. Online quizzes take their maximum score
 * from their questions. Final assessments cannot be changed here.
 */
class SaveAssessment
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly AnnounceTest $announce,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated fields
     */
    public function handle(ClassOffering $offering, array $data, ?Assessment $assessment = null): Assessment
    {
        $term = Term::findOrFail($data['term_id']);

        if ($term->academic_year_id !== $offering->academic_year_id) {
            throw ValidationException::withMessages(['term_id' => __('Choose a term of the class\'s academic year.')]);
        }

        if ($offering->term_id !== null && $offering->term_id !== $term->id) {
            throw ValidationException::withMessages(['term_id' => __('This class runs in another term.')]);
        }

        if ($assessment !== null && $assessment->status->isFinal()) {
            throw ValidationException::withMessages(['title' => __('Marks are final; reopen the assessment to change it.')]);
        }

        if (ResultsLock::isLocked($offering->id, $term->id) || ($assessment && ResultsLock::isLocked($offering->id, $assessment->term_id))) {
            throw ValidationException::withMessages(['term_id' => __('Results for this term are already approved.')]);
        }

        if (isset($data['scheduled_at'], $data['closes_at']) && $data['closes_at'] <= $data['scheduled_at']) {
            throw ValidationException::withMessages(['closes_at' => __('The closing time must be after the start time.')]);
        }

        $delivery = AssessmentDelivery::from($data['delivery']);

        if ($assessment !== null && $assessment->status !== AssessmentStatus::Draft && $assessment->delivery !== $delivery) {
            throw ValidationException::withMessages(['delivery' => __('The delivery can only be changed while the assessment is a draft.')]);
        }

        if ($delivery === AssessmentDelivery::Online) {
            $data['max_score'] = $assessment !== null ? (float) $assessment->questions()->sum('points') : 0;
        } elseif (! isset($data['max_score']) || (float) $data['max_score'] <= 0) {
            throw ValidationException::withMessages(['max_score' => __('Enter the maximum score.')]);
        }

        $assessment ??= new Assessment([
            'class_offering_id' => $offering->id,
            'created_by_membership_id' => $this->currentSchool->membership()?->id,
        ]);

        $before = $assessment->scheduled_at?->copy();
        $assessment->fill($data);
        $moved = $assessment->exists && $assessment->isDirty('scheduled_at');
        if ($moved) {
            $assessment->reminded_at = null;
        }
        $assessment->save();

        // A scheduled test with a new date (Decision #99).
        if ($moved) {
            $this->announce->moved($assessment, $before);
        }

        return $assessment;
    }
}

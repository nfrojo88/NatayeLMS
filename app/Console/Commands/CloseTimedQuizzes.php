<?php

namespace App\Console\Commands;

use App\Domains\Assessments\Actions\TakeQuiz;
use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use Illuminate\Console\Command;

/**
 * Submits quiz attempts whose time ran out while the student was away, with
 * the answers they saved (Decision #121).
 */
class CloseTimedQuizzes extends Command
{
    protected $signature = 'nataye:close-timed-quizzes';

    protected $description = 'Submit online quiz attempts whose time limit has passed';

    public function handle(CurrentSchool $currentSchool, TakeQuiz $quiz): int
    {
        $closed = 0;
        $cutoff = now()->subSeconds(TakeQuiz::GRACE_SECONDS);

        $schoolIds = AssessmentAttempt::withoutGlobalScopes()
            ->where('status', AttemptStatus::InProgress)
            ->where('deadline_at', '<', $cutoff)
            ->distinct()
            ->pluck('school_id');

        School::whereIn('id', $schoolIds)->each(function (School $school) use ($currentSchool, $quiz, $cutoff, &$closed) {
            $currentSchool->run($school, function () use ($quiz, $cutoff, &$closed) {
                AssessmentAttempt::where('status', AttemptStatus::InProgress)
                    ->where('deadline_at', '<', $cutoff)
                    ->with('assessment.questions')
                    ->get()
                    ->each(function (AssessmentAttempt $attempt) use ($quiz, &$closed) {
                        $quiz->forceSubmit($attempt);
                        $closed++;
                    });
            });
        });

        $this->info("{$closed} quiz attempts submitted.");

        return self::SUCCESS;
    }
}

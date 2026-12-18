<?php

namespace App\Domains\Academy;

use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyAttemptAnswer;
use App\Domains\Academy\Models\AcademyQuestion;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Practising for the national exams (Decision #113). Topic sets are answered
 * one question at a time with the answer and explanation straight after.
 * Mock exams and past papers are sat against the clock and marked when
 * handed in (or when time runs out), then reviewed question by question.
 */
class Practice
{
    /** Seconds after the deadline that a paper handed in still counts (slow connections). */
    public const GRACE_SECONDS = 120;

    public const MAX_IMPORT = 200;

    public function __construct(private readonly Academy $academy) {}

    public function canOpen(User $user, ?School $school, AcademyQuestionSet $set): bool
    {
        return $set->is_free || $this->academy->hasAccess($user, $school);
    }

    /**
     * Carry on with an unfinished attempt, or start a new one.
     */
    public function start(AcademyQuestionSet $set, User $user): AcademyAttempt
    {
        $total = $set->questions()->count();
        abort_if($total === 0, 404);

        $open = AcademyAttempt::where('academy_question_set_id', $set->id)->where('user_id', $user->id)->whereNull('submitted_at')->latest('id')->first();
        if ($open !== null && $this->closeIfExpired($open) === false) {
            return $open;
        }

        return AcademyAttempt::create([
            'academy_question_set_id' => $set->id,
            'user_id' => $user->id,
            'started_at' => now(),
            'deadline_at' => $set->kind->isTimed() && $set->duration_minutes ? now()->addMinutes($set->duration_minutes) : null,
            'total' => $total,
        ]);
    }

    /**
     * Topic practice: the first answer to each question counts.
     */
    public function answer(AcademyAttempt $attempt, AcademyQuestion $question, int $chosen): AcademyAttemptAnswer
    {
        abort_if($attempt->isFinished() || $question->academy_question_set_id !== $attempt->academy_question_set_id, 404);
        if ($chosen < 0 || $chosen >= count($question->options)) {
            throw ValidationException::withMessages(['chosen' => __('Choose one of the answers.')]);
        }

        $answer = AcademyAttemptAnswer::firstOrCreate(
            ['academy_attempt_id' => $attempt->id, 'academy_question_id' => $question->id],
            ['chosen_option' => $chosen, 'is_correct' => $chosen === $question->correct_option],
        );

        if ($attempt->answers()->count() >= $attempt->total) {
            $this->finish($attempt);
        }

        return $answer;
    }

    /**
     * Timed exams: mark the whole paper. Answers sent well after time is up are not counted.
     *
     * @param  array<int|string, int|string|null>  $chosen  question id => option
     */
    public function submit(AcademyAttempt $attempt, array $chosen): AcademyAttempt
    {
        if ($attempt->isFinished()) {
            return $attempt;
        }
        if ($attempt->deadline_at !== null && now()->greaterThan($attempt->deadline_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            $chosen = [];
        }

        return DB::transaction(function () use ($attempt, $chosen) {
            $questions = AcademyQuestion::where('academy_question_set_id', $attempt->academy_question_set_id)->get();
            foreach ($questions as $question) {
                $value = $chosen[$question->id] ?? null;
                $option = is_numeric($value) && (int) $value >= 0 && (int) $value < count($question->options) ? (int) $value : null;
                AcademyAttemptAnswer::updateOrCreate(
                    ['academy_attempt_id' => $attempt->id, 'academy_question_id' => $question->id],
                    ['chosen_option' => $option, 'is_correct' => $option === $question->correct_option],
                );
            }

            return $this->finish($attempt->setAttribute('total', $questions->count()));
        });
    }

    /**
     * Hand in a timed paper whose time (and grace) has run out. True when it was closed.
     */
    public function closeIfExpired(AcademyAttempt $attempt): bool
    {
        if ($attempt->isFinished() || $attempt->deadline_at === null || now()->lessThanOrEqualTo($attempt->deadline_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            return false;
        }
        $this->submit($attempt, []);

        return true;
    }

    /**
     * Add questions pasted as text. Each question is a block separated by a blank line:
     *
     *   1. What is 2 + 3?
     *   A. 4
     *   B. 5
     *   Answer: B
     *   Explanation: 2 + 3 = 5.
     */
    public function import(AcademyQuestionSet $set, string $text): int
    {
        $blocks = preg_split('/\R\s*\R/', trim(str_replace("\r\n", "\n", $text))) ?: [];
        $blocks = array_values(array_filter(array_map('trim', $blocks), fn ($b) => $b !== ''));
        if ($blocks === []) {
            throw ValidationException::withMessages(['questions' => __('Paste at least one question.')]);
        }
        if (count($blocks) > self::MAX_IMPORT) {
            throw ValidationException::withMessages(['questions' => __('Paste up to :count questions at a time.', ['count' => self::MAX_IMPORT])]);
        }

        $parsed = [];
        foreach ($blocks as $i => $block) {
            $parsed[] = $this->parseBlock($block, $i + 1);
        }

        return DB::transaction(function () use ($set, $parsed) {
            $next = (int) $set->questions()->max('sequence');
            foreach ($parsed as $question) {
                $set->questions()->create($question + ['sequence' => ++$next]);
            }

            return count($parsed);
        });
    }

    /** @return array{body: string, options: list<string>, correct_option: int, explanation: ?string} */
    private function parseBlock(string $block, int $number): array
    {
        $body = [];
        $options = [];
        $answer = null;
        $explanation = [];
        $section = 'body';

        foreach (preg_split('/\R/', $block) ?: [] as $line) {
            $line = rtrim($line);
            if (preg_match('/^\s*([A-Ea-e])\s*[.)]\s+(.+)$/u', $line, $m) && $section !== 'explanation' && strtoupper($m[1]) === (AcademyQuestion::LETTERS[count($options)] ?? null)) {
                $options[] = trim($m[2]);
                $section = 'options';
            } elseif (preg_match('/^\s*(answer|correct answer|መልስ)\s*[:：]\s*([A-Ea-e])\b/iu', $line, $m)) {
                $answer = array_search(strtoupper($m[2]), AcademyQuestion::LETTERS, true);
                $section = 'answer';
            } elseif (preg_match('/^\s*(explanation|ማብራሪያ)\s*[:：]\s*(.*)$/iu', $line, $m)) {
                $explanation[] = $m[2];
                $section = 'explanation';
            } elseif ($section === 'explanation') {
                $explanation[] = $line;
            } elseif ($section === 'body') {
                $body[] = $body === [] ? preg_replace('/^\s*\d+\s*[.)]\s*/', '', $line) : $line;
            } elseif ($section === 'options' && $options !== []) {
                $options[count($options) - 1] .= ' '.trim($line);
            }
        }

        $body = trim(implode("\n", $body));
        $problem = match (true) {
            $body === '' => __('the question text is missing'),
            count($options) < 2 => __('it needs at least two answers, written A. … B. …'),
            $answer === null || $answer === false => __('the “Answer: B” line is missing'),
            $answer >= count($options) => __('the answer letter is not one of its choices'),
            default => null,
        };
        if ($problem !== null) {
            throw ValidationException::withMessages(['questions' => __('Question :number: :problem.', ['number' => $number, 'problem' => $problem])]);
        }

        return ['body' => $body, 'options' => $options, 'correct_option' => (int) $answer, 'explanation' => trim(implode("\n", $explanation)) ?: null];
    }

    private function finish(AcademyAttempt $attempt): AcademyAttempt
    {
        $attempt->update([
            'submitted_at' => now(),
            'score' => $attempt->answers()->where('is_correct', true)->count(),
            'total' => $attempt->total,
        ]);

        return $attempt;
    }
}

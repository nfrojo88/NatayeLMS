<?php

namespace App\Domains\Assessments;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Assessments\Actions\SaveQuestion;
use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Enums\QuestionType;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentQuestion;
use App\Domains\Assessments\Models\QuestionBankItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The school question bank (Decision #124). Items are kept by subject, grade
 * and topic; adding one to a quiz copies it, so later edits to the bank never
 * change a quiz students have taken. Results are counted per item across
 * every quiz that used it.
 */
class QuestionBank
{
    public const MAX_DRAW = 30;

    public function __construct(private readonly SaveQuestion $questions) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, User $by, ?QuestionBankItem $item = null): QuestionBankItem
    {
        $type = QuestionType::from($data['question_type']);
        [$options, $key] = $this->questions->optionsAndKey($type, $data);

        $item ??= new QuestionBankItem(['created_by' => $by->id]);
        $item->fill([
            'subject_id' => (int) $data['subject_id'],
            'grade_id' => filled($data['grade_id'] ?? null) ? (int) $data['grade_id'] : null,
            'topic' => $this->topic($data['topic'] ?? null),
            'difficulty' => in_array($data['difficulty'] ?? null, QuestionBankItem::DIFFICULTIES, true) ? $data['difficulty'] : null,
            'question_type' => $type,
            'question_text' => trim($data['question_text']),
            'points' => $data['points'],
            'options_json' => $options,
            'answer_key_json' => $key,
            'explanation' => filled($data['explanation'] ?? null) ? trim($data['explanation']) : null,
        ])->save();

        return $item;
    }

    /**
     * Keep a quiz question in the bank. A question already kept (or the same
     * text for the same subject and grade) is not saved twice.
     *
     * @return array{0: QuestionBankItem, 1: bool} the item and whether it is new
     */
    public function fromQuestion(AssessmentQuestion $question, ClassOffering $offering, User $by, ?string $topic = null): array
    {
        if ($question->bank_item_id && ($item = QuestionBankItem::find($question->bank_item_id))) {
            return [$item, false];
        }

        $item = QuestionBankItem::where('subject_id', $offering->subject_id)
            ->where('grade_id', $offering->grade_id)
            ->where('question_text', $question->question_text)
            ->first();
        $created = $item === null;

        $item ??= QuestionBankItem::create([
            'subject_id' => $offering->subject_id,
            'grade_id' => $offering->grade_id,
            'topic' => $this->topic($topic),
            'question_type' => $question->question_type,
            'question_text' => $question->question_text,
            'points' => $question->points,
            'options_json' => $question->options_json,
            'answer_key_json' => $question->answer_key_json,
            'explanation' => $question->explanation,
            'created_by' => $by->id,
        ]);

        $question->update(['bank_item_id' => $item->id]);

        return [$item, $created];
    }

    /**
     * Copy bank items into a draft quiz, skipping those it already has.
     *
     * @param  iterable<QuestionBankItem>  $items
     */
    public function addToAssessment(Assessment $assessment, iterable $items): int
    {
        $this->questions->ensureDraft($assessment);

        return DB::transaction(function () use ($assessment, $items) {
            $have = $assessment->questions()->whereNotNull('bank_item_id')->pluck('bank_item_id')->all();
            $sequence = (int) $assessment->questions()->max('sequence');
            $added = 0;

            foreach ($items as $item) {
                if (in_array($item->id, $have, true)) {
                    continue;
                }
                AssessmentQuestion::create([
                    'assessment_id' => $assessment->id,
                    'bank_item_id' => $item->id,
                    'sequence' => ++$sequence,
                    'question_type' => $item->question_type,
                    'question_text' => $item->question_text,
                    'points' => $item->points,
                    'options_json' => $item->options_json,
                    'answer_key_json' => $item->answer_key_json,
                    'explanation' => $item->explanation,
                ]);
                $have[] = $item->id;
                $added++;
            }

            $this->questions->syncMaxScore($assessment);

            return $added;
        });
    }

    /**
     * Add up to $count random bank questions the quiz does not have yet.
     */
    public function draw(Assessment $assessment, ClassOffering $offering, int $count, ?string $topic = null, ?string $difficulty = null): int
    {
        $count = max(1, min(self::MAX_DRAW, $count));
        $have = $assessment->questions()->whereNotNull('bank_item_id')->pluck('bank_item_id');

        $items = $this->forOffering($offering)
            ->when(filled($topic), fn ($q) => $q->where('topic', $topic))
            ->when(filled($difficulty), fn ($q) => $q->where('difficulty', $difficulty))
            ->whereNotIn('id', $have)
            ->inRandomOrder()
            ->limit($count)
            ->get();

        return $this->addToAssessment($assessment, $items);
    }

    /**
     * Items that fit a class: the same subject, for its grade or any grade.
     *
     * @return Builder<QuestionBankItem>
     */
    public function forOffering(ClassOffering $offering): Builder
    {
        return QuestionBankItem::where('subject_id', $offering->subject_id)
            ->where(fn ($q) => $q->where('grade_id', $offering->grade_id)->orWhereNull('grade_id'));
    }

    /**
     * Topics already used, for suggestions.
     *
     * @return list<string>
     */
    public function topics(?int $subjectId = null): array
    {
        return QuestionBankItem::whereNotNull('topic')
            ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId))
            ->distinct()->orderBy('topic')->pluck('topic')->all();
    }

    /**
     * How each item did: quizzes that used it, answers marked, and answers
     * with full points. Answers still being written are not counted.
     *
     * @param  Collection<int, int>|list<int>  $ids
     * @return Collection<int, array{quizzes: int, answered: int, correct: int, percent: int|null}>
     */
    public function stats(Collection|array $ids): Collection
    {
        $ids = collect($ids)->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $quizzes = AssessmentQuestion::whereIn('bank_item_id', $ids)
            ->groupBy('bank_item_id')
            ->selectRaw('bank_item_id, count(distinct assessment_id) as quizzes')
            ->pluck('quizzes', 'bank_item_id');

        $answers = DB::table('assessment_answers as a')
            ->join('assessment_questions as q', 'q.id', '=', 'a.question_id')
            ->join('assessment_attempts as t', 't.id', '=', 'a.attempt_id')
            ->whereIn('q.bank_item_id', $ids)
            ->whereNotNull('a.score_awarded')
            ->where('t.status', '!=', AttemptStatus::InProgress->value)
            ->groupBy('q.bank_item_id')
            ->selectRaw('q.bank_item_id, count(*) as answered, sum(case when a.score_awarded >= q.points then 1 else 0 end) as correct')
            ->get()
            ->keyBy('bank_item_id');

        return $ids->mapWithKeys(function (int $id) use ($quizzes, $answers) {
            $row = $answers->get($id);
            $answered = (int) ($row->answered ?? 0);
            $correct = (int) ($row->correct ?? 0);

            return [$id => [
                'quizzes' => (int) ($quizzes[$id] ?? 0),
                'answered' => $answered,
                'correct' => $correct,
                'percent' => $answered > 0 ? (int) round($correct * 100 / $answered) : null,
            ]];
        });
    }

    private function topic(mixed $topic): ?string
    {
        $topic = trim((string) $topic);

        return $topic === '' ? null : mb_substr($topic, 0, 120);
    }
}

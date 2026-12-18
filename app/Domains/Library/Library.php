<?php

namespace App\Domains\Library;

use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Library\Models\LibraryBook;
use App\Domains\Library\Models\LibraryLoan;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lending and returning library books (Decision #106).
 */
class Library
{
    /** Books a student may hold at once. */
    public const MAX_LOANS = 3;

    /** Default loan period in days. */
    public const LOAN_DAYS = 14;

    /** Longest loan in days (for the holidays). */
    public const MAX_LOAN_DAYS = 90;

    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    public function today(): string
    {
        return $this->currentSchool->require()->today()->toDateString();
    }

    public function defaultDueDate(): string
    {
        return $this->currentSchool->require()->today()->addDays(self::LOAN_DAYS)->toDateString();
    }

    public function lend(LibraryBook $book, Student $student, string $dueOn): LibraryLoan
    {
        $today = $this->today();

        if ($book->archived_at !== null) {
            throw ValidationException::withMessages(['admission_number' => __('This book has been removed from the library.')]);
        }
        if ($student->status !== StudentStatus::Active) {
            throw ValidationException::withMessages(['admission_number' => __('Only current students can borrow books.')]);
        }
        if ($dueOn <= $today || $dueOn > $this->currentSchool->require()->today()->addDays(self::MAX_LOAN_DAYS)->toDateString()) {
            throw ValidationException::withMessages(['due_on' => __('Choose a return date within :days days.', ['days' => self::MAX_LOAN_DAYS])]);
        }

        return DB::transaction(function () use ($book, $student, $dueOn, $today) {
            // Lock the book so two desks cannot lend the last copy at once.
            $book = LibraryBook::whereKey($book->id)->lockForUpdate()->firstOrFail();
            $out = LibraryLoan::out()->where('library_book_id', $book->id)->count();
            if ($out >= $book->copies) {
                throw ValidationException::withMessages(['admission_number' => __('Every copy of this book is on loan.')]);
            }
            $held = LibraryLoan::out()->where('student_id', $student->id)->get(['library_book_id']);
            if ($held->contains('library_book_id', $book->id)) {
                throw ValidationException::withMessages(['admission_number' => __(':name already has this book.', ['name' => $student->first_name])]);
            }
            if ($held->count() >= self::MAX_LOANS) {
                throw ValidationException::withMessages(['admission_number' => __(':name already has :count books. One must come back first.', ['name' => $student->first_name, 'count' => self::MAX_LOANS])]);
            }

            return LibraryLoan::create([
                'library_book_id' => $book->id,
                'student_id' => $student->id,
                'lent_on' => $today,
                'due_on' => $dueOn,
                'lent_by_membership_id' => $this->currentSchool->membership()?->id,
            ]);
        });
    }

    public function giveBack(LibraryLoan $loan): bool
    {
        if ($loan->returned_on !== null) {
            return false;
        }

        $loan->update(['returned_on' => $this->today(), 'returned_to_membership_id' => $this->currentSchool->membership()?->id]);

        return true;
    }

    /**
     * Remind the students (and their families) about overdue books, at most
     * once a day per loan. Returns how many loans were reminded.
     *
     * @param  Collection<int, LibraryLoan>  $loans
     */
    public function remind(Collection $loans): int
    {
        $today = $this->today();
        $school = $this->currentSchool->require();
        $count = 0;

        foreach ($loans as $loan) {
            if (! $loan->isOverdue($today) || ($loan->reminded_at !== null && $school->local($loan->reminded_at, 'Y-m-d') === $today)) {
                continue;
            }
            $loan->loadMissing('book');
            $this->notify->handle(
                [$loan->student_id],
                SchoolNotification::KIND_LIBRARY,
                'Library book overdue',
                "Please bring back \"{$loan->book->title}\". It was due on {$loan->due_on->format('M j')}.",
                route('learn.library'),
                true,
            );
            $loan->update(['reminded_at' => now()]);
            $count++;
        }

        return $count;
    }
}

<?php

namespace App\Domains\Library\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A copy of a library book lent to a student (Decision #106).
 */
class LibraryLoan extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'library_book_id', 'student_id', 'lent_on', 'due_on', 'returned_on', 'reminded_at',
        'lent_by_membership_id', 'returned_to_membership_id',
    ];

    protected $attributes = ['returned_on' => null, 'reminded_at' => null];

    protected function casts(): array
    {
        return ['lent_on' => 'immutable_date', 'due_on' => 'immutable_date', 'returned_on' => 'immutable_date', 'reminded_at' => 'datetime'];
    }

    /** @return BelongsTo<LibraryBook, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'library_book_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function lentBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'lent_by_membership_id');
    }

    /** @param Builder<LibraryLoan> $query */
    public function scopeOut(Builder $query): void
    {
        $query->whereNull('returned_on');
    }

    /** @param Builder<LibraryLoan> $query */
    public function scopeOverdueOn(Builder $query, string $today): void
    {
        $query->whereNull('returned_on')->where('due_on', '<', $today);
    }

    /** Compared as dates in the school's time zone. */
    public function isOverdue(string $today): bool
    {
        return $this->returned_on === null && $this->due_on->toDateString() < $today;
    }

    public function daysOverdue(string $today): int
    {
        return $this->isOverdue($today) ? (int) $this->due_on->diffInDays($today) : 0;
    }
}

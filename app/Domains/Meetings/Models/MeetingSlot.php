<?php

namespace App\Domains\Meetings\Models;

use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A time a teacher offers for a parent–teacher meeting, free or booked by
 * a guardian for one child (Decision #90).
 */
class MeetingSlot extends Model
{
    use BelongsToSchool;

    public const LENGTHS = [10, 15, 20, 30];

    /** Most slots made in one go. */
    public const MAX_PER_BATCH = 24;

    /** How far ahead slots may be offered, in days. */
    public const MAX_DAYS_AHEAD = 60;

    /** Guardians book and cancel up to this many minutes before the start. */
    public const BOOK_BEFORE_MINUTES = 60;

    protected $fillable = [
        'school_id', 'teacher_membership_id', 'starts_at', 'ends_at', 'location',
        'student_id', 'booked_by_user_id', 'booked_at', 'parent_note', 'cancelled_at', 'cancel_reason',
    ];

    protected $attributes = [
        'location' => null, 'student_id' => null, 'booked_by_user_id' => null, 'booked_at' => null,
        'parent_note' => null, 'cancelled_at' => null, 'cancel_reason' => null,
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'booked_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function isBooked(): bool
    {
        return $this->student_id !== null;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** Whether a guardian may still book or cancel it. */
    public function isOpenForChanges(): bool
    {
        return ! $this->isCancelled() && $this->starts_at->gt(now()->addMinutes(self::BOOK_BEFORE_MINUTES));
    }

    /**
     * @param  Builder<MeetingSlot>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereNull('cancelled_at')->where('ends_at', '>', now());
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by_user_id');
    }
}

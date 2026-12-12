<?php

namespace App\Domains\Attendance\Models;

use App\Domains\Attendance\Enums\AbsenceNoteStatus;
use App\Domains\Attendance\Enums\AbsenceReason;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * A note that a student is or was away (Decision #81). Accepted notes turn
 * absences in those days into "excused".
 */
class AbsenceNote extends Model
{
    use Auditable, BelongsToSchool;

    /** Longest absence one note may cover, in days. */
    public const MAX_DAYS = 30;

    /** How far back a note may start, in days. */
    public const MAX_DAYS_BACK = 30;

    /** How far ahead a note may end, in days. */
    public const MAX_DAYS_AHEAD = 90;

    protected $fillable = [
        'school_id', 'student_id', 'guardian_id', 'submitted_by_user_id', 'starts_on', 'ends_on',
        'reason', 'details', 'status', 'reviewed_by_user_id', 'reviewed_at', 'review_note',
    ];

    protected $attributes = [
        'status' => 'pending', 'details' => null, 'guardian_id' => null,
        'reviewed_by_user_id' => null, 'reviewed_at' => null, 'review_note' => null,
    ];

    protected function casts(): array
    {
        return [
            'reason' => AbsenceReason::class,
            'status' => AbsenceNoteStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<User, $this> */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /**
     * Notes touching the days from $from to $to (inclusive).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCovering(Builder $query, CarbonInterface $from, ?CarbonInterface $to = null): Builder
    {
        return $query->whereDate('starts_on', '<=', ($to ?? $from)->toDateString())
            ->whereDate('ends_on', '>=', $from->toDateString());
    }

    /**
     * Accepted and waiting notes of these students on one day, keyed by
     * student id (an accepted note wins over a waiting one).
     *
     * @param  iterable<int>  $studentIds
     * @return Collection<int, self>
     */
    public static function onDay(iterable $studentIds, CarbonInterface $day): Collection
    {
        return self::whereIn('student_id', collect($studentIds))
            ->whereIn('status', [AbsenceNoteStatus::Approved, AbsenceNoteStatus::Pending])
            ->covering($day)
            ->get()
            ->sortBy(fn (self $note) => $note->status === AbsenceNoteStatus::Approved ? 0 : 1)
            ->unique('student_id')
            ->keyBy('student_id');
    }

    public function isPending(): bool
    {
        return $this->status === AbsenceNoteStatus::Pending;
    }

    public function dateLabel(): string
    {
        return $this->starts_on->isSameDay($this->ends_on)
            ? $this->starts_on->translatedFormat('D, M j, Y')
            : $this->starts_on->translatedFormat('M j').' – '.$this->ends_on->translatedFormat('M j, Y');
    }
}

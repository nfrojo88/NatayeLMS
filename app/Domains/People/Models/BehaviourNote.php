<?php

namespace App\Domains\People\Models;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Enums\BehaviourCategory;
use App\Domains\People\Enums\BehaviourKind;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Praise or a concern about a student, written by a teacher (Decision #101).
 */
class BehaviourNote extends Model
{
    use Auditable, BelongsToSchool;

    public const MAX_LENGTH = 1000;

    /** The author may delete their own note for this many days. */
    public const EDIT_DAYS = 7;

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id', 'class_offering_id', 'kind', 'category',
        'noted_on', 'note', 'shared_with_family', 'written_by_membership_id',
    ];

    protected function casts(): array
    {
        return [
            'kind' => BehaviourKind::class,
            'category' => BehaviourCategory::class,
            'noted_on' => 'date',
            'shared_with_family' => 'boolean',
        ];
    }

    /**
     * Notes shared with a student and their family, newest first.
     *
     * @return Builder<BehaviourNote>
     */
    public static function sharedFor(Student $student): Builder
    {
        return self::where('student_id', $student->id)
            ->where('shared_with_family', true)
            ->with(['writtenBy.user', 'offering.subject'])
            ->orderByDesc('noted_on')->orderByDesc('id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<ClassOffering, $this> */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class, 'class_offering_id');
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function writtenBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'written_by_membership_id');
    }
}

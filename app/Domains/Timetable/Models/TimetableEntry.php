<?php

namespace App\Domains\Timetable\Models;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableEntry extends Model
{
    use Auditable, BelongsToSchool;

    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    protected $table = 'class_timetables';

    protected $fillable = [
        'school_id', 'academic_year_id', 'section_id', 'class_offering_id', 'day_of_week',
        'starts_at', 'ends_at', 'subject_id', 'teacher_membership_id', 'room',
    ];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    /**
     * @return BelongsTo<ClassOffering, $this>
     */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class, 'class_offering_id');
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<SchoolMembership, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }
}

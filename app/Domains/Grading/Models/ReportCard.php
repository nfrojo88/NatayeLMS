<?php

namespace App\Domains\Grading\Models;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportCard extends Model
{
    use Auditable, BelongsToSchool;

    public const DISK = 'local';

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id', 'term_id', 'section_id', 'status',
        'storage_key', 'summary_json', 'generated_at', 'published_at',
    ];

    protected $hidden = ['storage_key'];

    protected $attributes = ['status' => 'generating'];

    protected function casts(): array
    {
        return [
            'status' => ReportCardStatus::class,
            'summary_json' => 'array',
            'generated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return HasMany<ReportCardItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReportCardItem::class);
    }
}

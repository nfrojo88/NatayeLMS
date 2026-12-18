<?php

namespace App\Domains\Communication\Models;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A permission slip for a trip or event, sent to the families of one or
 * more sections (Decision #104).
 */
class ConsentRequest extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'academic_year_id', 'title', 'details', 'event_date', 'respond_by', 'closed', 'reminded_at', 'created_by_membership_id',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'immutable_date',
            'respond_by' => 'immutable_date',
            'closed' => 'boolean',
            'reminded_at' => 'datetime',
        ];
    }

    /** Families may answer or change their answer until it is closed or the reply date has passed. */
    public function isOpen(CarbonInterface $today): bool
    {
        return ! $this->closed && $this->respond_by->toDateString() >= $today->toDateString();
    }

    /** @return BelongsToMany<Section, $this> */
    public function sections(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'consent_request_sections');
    }

    /** @return HasMany<ConsentResponse, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(ConsentResponse::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'created_by_membership_id');
    }
}

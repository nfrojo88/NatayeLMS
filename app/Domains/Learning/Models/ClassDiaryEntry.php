<?php

namespace App\Domains\Learning\Models;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a class covered on one day, and any homework (Decision #92).
 */
class ClassDiaryEntry extends Model
{
    use Auditable, BelongsToSchool;

    /** Teachers may write or change entries this many days back. */
    public const EDIT_DAYS = 30;

    /** Students and families see this many days back. */
    public const SHOW_DAYS = 14;

    protected $fillable = [
        'school_id', 'class_offering_id', 'entry_date', 'topic', 'notes', 'homework', 'written_by_membership_id',
    ];

    protected $attributes = ['notes' => null, 'homework' => null];

    protected function casts(): array
    {
        return ['entry_date' => 'date'];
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

<?php

namespace App\Domains\Tenancy\Concerns;

use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Exceptions\CrossSchoolWrite;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For every school-owned (tenant) model.
 *
 * - Reads are limited to the current school; with no current school they fail.
 * - school_id is filled from the current school on create.
 * - Writing a record of another school while a school is current is refused.
 *
 * @mixin Model
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        // "saving" runs before "creating", so school_id is filled and checked here.
        static::saving(function (Model $model): void {
            $current = app(CurrentSchool::class);

            if (empty($model->getAttribute('school_id'))) {
                $model->setAttribute('school_id', $current->require($model::class)->id);
            }

            $modelSchoolId = (int) $model->getAttribute('school_id');

            if ($current->id() !== null && $modelSchoolId !== $current->id()) {
                throw CrossSchoolWrite::forModel($model::class, $modelSchoolId, $current->id());
            }
        });
    }

    /**
     * Explicitly query across all schools. Only for platform-level code.
     *
     * @return Builder<static>
     */
    public static function acrossSchools(): Builder
    {
        return static::query()->withoutGlobalScope(SchoolScope::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}

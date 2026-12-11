<?php

namespace App\Domains\Academics\Models;

use App\Domains\Academics\Enums\AcademicYearStatus;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'start_date', 'end_date', 'status', 'is_current'];

    protected $attributes = ['status' => 'planned', 'is_current' => false];

    protected array $auditExclude = ['current_key'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => AcademicYearStatus::class,
            'is_current' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class)->orderBy('sequence');
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }
}

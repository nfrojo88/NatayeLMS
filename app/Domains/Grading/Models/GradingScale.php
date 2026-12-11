<?php

namespace App\Domains\Grading\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScale extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'is_default', 'status'];

    protected $attributes = ['is_default' => false, 'status' => 'active'];

    protected array $auditExclude = ['default_key'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public static function default(): ?self
    {
        return static::where('is_default', true)->with('bands')->first();
    }

    /**
     * The band for a percentage: the highest band whose minimum it reaches.
     */
    public function bandFor(float $percent): ?GradingScaleBand
    {
        return $this->bands
            ->sortByDesc(fn (GradingScaleBand $b) => (float) $b->min_percent)
            ->first(fn (GradingScaleBand $b) => round($percent, 2) >= (float) $b->min_percent);
    }

    /**
     * @return HasMany<GradingScaleBand, $this>
     */
    public function bands(): HasMany
    {
        return $this->hasMany(GradingScaleBand::class)->orderByDesc('min_percent');
    }
}

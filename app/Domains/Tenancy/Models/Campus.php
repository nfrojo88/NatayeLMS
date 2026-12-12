<?php

namespace App\Domains\Tenancy\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campus extends Model
{
    use Auditable, BelongsToSchool;

    public const ACTIVE = 'active';

    public const INACTIVE = 'inactive';

    protected $fillable = ['school_id', 'name', 'code', 'address', 'status'];

    protected $attributes = ['status' => self::ACTIVE];

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::ACTIVE);
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * @return HasMany<SchoolMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(SchoolMembership::class);
    }
}

<?php

namespace App\Domains\Access\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A role either belongs to one school or, with a null school_id, is a
 * system role every school can use.
 */
class Role extends Model
{
    use Auditable;

    protected $fillable = ['school_id', 'name', 'code', 'description', 'is_system'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    /**
     * Roles a school may assign: system roles plus the school's own roles.
     *
     * @param  Builder<Role>  $query
     */
    public function scopeAvailableTo(Builder $query, School $school): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('school_id')->orWhere('school_id', $school->id));
    }
}

<?php

namespace App\Domains\Tenancy\Models;

use App\Domains\Access\Models\Role;
use App\Domains\Access\SystemRoles;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Models\User;
use Database\Factories\SchoolMembershipFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

#[UseFactory(SchoolMembershipFactory::class)]
class SchoolMembership extends Model
{
    /** @use HasFactory<SchoolMembershipFactory> */
    use Auditable, BelongsToSchool, HasFactory;

    protected $fillable = ['school_id', 'user_id', 'campus_id', 'membership_status', 'joined_at', 'notification_preferences_json'];

    /** @var Collection<int, string>|null */
    private ?Collection $permissionCodesCache = null;

    protected function casts(): array
    {
        return [
            'membership_status' => MembershipStatus::class,
            'joined_at' => 'datetime',
            'notification_preferences_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Campus, $this>
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'membership_roles', 'membership_id', 'role_id');
    }

    public function isActive(): bool
    {
        return $this->membership_status === MembershipStatus::Active;
    }

    /**
     * @return Collection<int, string>
     */
    public function permissionCodes(): Collection
    {
        return $this->permissionCodesCache ??= $this->roles()
            ->with('permissions:id,code')
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('code'))
            ->unique()
            ->values();
    }

    public function hasPermission(string $code): bool
    {
        return $this->isActive() && $this->permissionCodes()->contains($code);
    }

    public function hasRole(string $roleCode): bool
    {
        return $this->roles()->where('code', $roleCode)->exists();
    }

    /**
     * Holds at least one staff role (not only student or parent).
     */
    public function isStaff(): bool
    {
        return $this->roles()->whereIn('code', SystemRoles::staffRoleCodes())->exists();
    }

    /**
     * Whether this member wants email for a kind of notification
     * (on unless turned off).
     */
    public function wantsEmail(string $kind): bool
    {
        return ($this->notification_preferences_json['email'][$kind] ?? true) !== false;
    }

    public function flushPermissionCache(): void
    {
        $this->permissionCodesCache = null;
    }
}

<?php

namespace App\Models;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\SchoolScope;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A person who can sign in. Users are platform-wide; what they can see
 * comes from their memberships in schools.
 */
#[Fillable(['name', 'email', 'phone', 'password', 'status'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Defaults matching the database, so new instances are complete.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'is_platform_admin' => false,
        'locale' => null,
        'phone' => null,
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'is_platform_admin' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * All memberships across schools. Unscoped on purpose: a user's own
     * memberships are needed before any school is chosen.
     *
     * @return HasMany<SchoolMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(SchoolMembership::class)->withoutGlobalScope(SchoolScope::class);
    }

    /**
     * Active memberships in schools that currently allow member access.
     *
     * @return HasMany<SchoolMembership, $this>
     */
    public function accessibleMemberships(): HasMany
    {
        return $this->memberships()
            ->where('membership_status', MembershipStatus::Active)
            ->whereHas('school', fn (Builder $q) => $q->whereIn('status', ['pending', 'active']));
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function hasAcceptedInvitation(): bool
    {
        return $this->password !== null;
    }
}

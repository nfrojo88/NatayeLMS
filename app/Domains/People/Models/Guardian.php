<?php

namespace App\Domains\People\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guardian extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'user_id', 'full_name', 'email', 'phone', 'address'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<StudentGuardian, $this>
     */
    public function studentLinks(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    /**
     * Where this guardian stands with the parent portal (Decision #80).
     */
    public function portalStatus(): string
    {
        return match (true) {
            $this->user_id !== null && $this->user?->hasAcceptedInvitation() => 'active',
            $this->user_id !== null => 'invited',
            $this->email === null => 'no_email',
            default => 'not_invited',
        };
    }

    public static function portalStatusLabel(string $status): string
    {
        return match ($status) {
            'active' => __('Using the portal'),
            'invited' => __('Invited, not signed in yet'),
            'no_email' => __('No email: cannot use the portal'),
            default => __('Invited once a link is verified'),
        };
    }

    public static function portalStatusColor(string $status): string
    {
        return match ($status) {
            'active' => 'green',
            'invited' => 'indigo',
            'no_email' => 'slate',
            default => 'amber',
        };
    }
}

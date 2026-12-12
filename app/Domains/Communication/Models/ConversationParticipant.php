<?php

namespace App\Domains\Communication\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationParticipant extends Model
{
    use BelongsToSchool;

    public const STAFF = 'staff';

    public const GUARDIAN = 'guardian';

    protected $fillable = ['school_id', 'conversation_id', 'user_id', 'role', 'last_read_at'];

    protected function casts(): array
    {
        return ['last_read_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isGuardian(): bool
    {
        return $this->role === self::GUARDIAN;
    }
}

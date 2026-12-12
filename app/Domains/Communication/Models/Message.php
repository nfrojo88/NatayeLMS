<?php

namespace App\Domains\Communication\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Messages cannot be edited or deleted by their sender. A reviewer can hide
 * one; the text stays in the database for the school's records.
 */
class Message extends Model
{
    use Auditable, BelongsToSchool;

    public const VISIBLE = 'visible';

    public const HIDDEN = 'hidden';

    public const MAX_LENGTH = 2000;

    /** The text is not copied into the audit log. */
    protected array $auditExclude = ['body'];

    protected $fillable = [
        'school_id', 'conversation_id', 'sender_user_id', 'body', 'status',
        'hidden_by_user_id', 'hidden_at', 'hidden_reason',
    ];

    protected $attributes = ['status' => self::VISIBLE];

    protected function casts(): array
    {
        return ['hidden_at' => 'datetime'];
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
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    /**
     * @return HasMany<MessageReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(MessageReport::class);
    }

    public function isHidden(): bool
    {
        return $this->status === self::HIDDEN;
    }
}

<?php

namespace App\Domains\Communication\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageReport extends Model
{
    use BelongsToSchool;

    public const OPEN = 'open';

    public const HIDDEN = 'hidden';

    public const DISMISSED = 'dismissed';

    protected $fillable = [
        'school_id', 'message_id', 'reported_by_user_id', 'reason', 'status',
        'resolved_by_user_id', 'resolved_at', 'resolution_note',
    ];

    protected $attributes = ['status' => self::OPEN];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }
}

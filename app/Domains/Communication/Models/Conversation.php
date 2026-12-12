<?php

namespace App\Domains\Communication\Models;

use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A conversation between one staff member and one guardian about a student.
 */
class Conversation extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'student_id', 'created_by_user_id', 'last_message_at'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return HasMany<ConversationParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function participant(User $user): ?ConversationParticipant
    {
        return $this->participants->firstWhere('user_id', $user->id);
    }

    /**
     * The other side of the conversation, seen from this user.
     */
    public function otherParticipant(User $user): ?ConversationParticipant
    {
        return $this->participants->first(fn (ConversationParticipant $p) => $p->user_id !== $user->id);
    }

    public function isUnreadFor(User $user): bool
    {
        $me = $this->participant($user);

        return $me !== null && $this->last_message_at !== null
            && ($me->last_read_at === null || $me->last_read_at->lt($this->last_message_at));
    }
}

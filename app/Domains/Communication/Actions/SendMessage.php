<?php

namespace App\Domains\Communication\Actions;

use App\Domains\Communication\Models\Conversation;
use App\Domains\Communication\Models\ConversationParticipant;
use App\Domains\Communication\Models\Message;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Localization\Locales;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Start a conversation (or continue the existing one between the same two
 * people about the same student) and notify the other side. Access is
 * checked by the caller with MessagingAccess.
 */
class SendMessage
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function start(User $sender, string $senderRole, Student $student, User $recipient, string $body): Conversation
    {
        $conversation = Conversation::where('student_id', $student->id)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $sender->id))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $recipient->id))
            ->first();

        if ($conversation === null) {
            $conversation = DB::transaction(function () use ($sender, $senderRole, $student, $recipient) {
                $conversation = Conversation::create(['student_id' => $student->id, 'created_by_user_id' => $sender->id]);
                $conversation->participants()->createMany([
                    ['user_id' => $sender->id, 'role' => $senderRole],
                    ['user_id' => $recipient->id, 'role' => $senderRole === ConversationParticipant::STAFF ? ConversationParticipant::GUARDIAN : ConversationParticipant::STAFF],
                ]);

                return $conversation;
            });
        }

        $this->reply($sender, $conversation->load('participants.user', 'student'), $body);

        return $conversation;
    }

    public function reply(User $sender, Conversation $conversation, string $body): Message
    {
        $message = DB::transaction(function () use ($sender, $conversation, $body) {
            $message = $conversation->messages()->create(['sender_user_id' => $sender->id, 'body' => trim($body)]);
            $conversation->update(['last_message_at' => $message->created_at]);
            $conversation->participants()->where('user_id', $sender->id)->update(['last_read_at' => $message->created_at]);

            return $message;
        });

        $this->notify($sender, $conversation);

        return $message;
    }

    private function notify(User $sender, Conversation $conversation): void
    {
        $school = $this->currentSchool->require();
        $recipient = $conversation->otherParticipant($sender)?->user;

        if ($recipient === null) {
            return;
        }

        // The message text is not copied into the notification or email.
        $locale = $recipient->locale ?? $school->setting('default_locale') ?? 'en';
        $locale = Locales::isSupported($locale) ? $locale : 'en';

        $recipient->notify(new SchoolNotification(
            $school->id,
            $school->name,
            SchoolNotification::KIND_MESSAGE,
            __('New message from :name', ['name' => $sender->name], $locale),
            __(':name sent you a message about :student. Open Nataye LMS to read it.', ['name' => $sender->name, 'student' => $conversation->student->first_name], $locale),
            route('messages.show', $conversation),
        ));
    }
}

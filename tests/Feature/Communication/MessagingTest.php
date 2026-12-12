<?php

namespace Tests\Feature\Communication;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Models\Conversation;
use App\Domains\Communication\Models\Message;
use App\Domains\Communication\Models\MessageReport;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use BuildsAssessmentClass;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
        $this->parent = User::factory()->create(['name' => 'Almaz Parent']);
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        $this->school->update(['settings_json' => array_merge($this->school->settings_json ?? [], ['messaging_enabled' => true])]);
    }

    private function link(Student $student, bool $verified = true): StudentGuardian
    {
        return app(CurrentSchool::class)->run($this->school, function () use ($student, $verified) {
            $link = app(LinkGuardian::class)->handle($student, ['full_name' => 'Almaz', 'relationship' => 'Mother', 'phone' => '+251911000001']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => $verified ? now() : null]);

            return $link;
        });
    }

    private function send(User $from, Student $student, User $to, string $body = 'Abel did well today.')
    {
        return $this->actingInSchool($from, $this->school)->post('/messages', ['recipient' => "{$student->id}:{$to->id}", 'body' => $body]);
    }

    private function conversation(): Conversation
    {
        return $this->inSchool($this->school)->run($this->school, fn () => Conversation::firstOrFail());
    }

    public function test_messaging_is_off_until_the_school_turns_it_on(): void
    {
        $this->link($this->student);
        $this->school->update(['settings_json' => array_merge($this->school->settings_json, ['messaging_enabled' => false])]);

        $this->actingInSchool($this->teacher, $this->school)->get('/messages')->assertNotFound();
        $this->actingInSchool($this->teacher, $this->school)->get('/dashboard')->assertDontSee(route('messages.index'));
        $this->send($this->teacher, $this->student, $this->parent)->assertNotFound();

        $this->actingInSchool($this->admin, $this->school)->put('/school/settings', [
            'name' => $this->school->name, 'timezone' => 'UTC', 'settings' => ['messaging_enabled' => '1'],
        ])->assertRedirect();
        $this->assertTrue($this->school->refresh()->setting('messaging_enabled'));
        $this->actingInSchool($this->teacher, $this->school)->get('/dashboard')->assertSee(route('messages.index'));
    }

    public function test_teacher_and_parent_exchange_messages(): void
    {
        $this->link($this->student);

        $this->actingInSchool($this->teacher, $this->school)->get('/messages/new')
            ->assertOk()->assertSee('Almaz Parent')->assertSee($this->student->fullName());

        $this->send($this->teacher, $this->student, $this->parent, 'Abel did well today.')->assertRedirect();
        $conversation = $this->conversation();

        // The parent is told a message arrived, without its text.
        $notification = DatabaseNotification::where('notifiable_id', $this->parent->id)->latest()->firstOrFail();
        $this->assertStringNotContainsString('did well', $notification->data['body'].$notification->data['title']);
        $this->assertSame(route('messages.show', $conversation), $notification->data['url']);

        $this->actingInSchool($this->parent, $this->school)->get('/messages')
            ->assertOk()->assertSee($this->teacher->name)->assertSee('font-semibold', false);
        $this->actingInSchool($this->parent, $this->school)->get("/messages/{$conversation->id}")
            ->assertOk()->assertSee('Abel did well today.');

        // The parent can start one too: their child's teacher is a contact, other teachers are not.
        $this->actingInSchool($this->parent, $this->school)->get('/messages/new')
            ->assertOk()->assertSee($this->teacher->name)->assertDontSee($this->otherTeacher->name);

        $this->actingInSchool($this->parent, $this->school)->post("/messages/{$conversation->id}", ['body' => 'Thank you!'])->assertRedirect();
        $this->send($this->parent, $this->student, $this->teacher, 'One more thing.')->assertRedirect(route('messages.show', $conversation));

        $this->assertSame(1, $this->inSchool($this->school)->run($this->school, fn () => Conversation::count()));
        $this->actingInSchool($this->teacher, $this->school)->get("/messages/{$conversation->id}")
            ->assertOk()->assertSeeInOrder(['Abel did well today.', 'Thank you!', 'One more thing.']);
    }

    public function test_only_the_right_people_can_message_and_read(): void
    {
        $this->link($this->student);
        $this->link($this->classmate, verified: false);

        // Not their student, an unverified child, a teacher who does not teach the child.
        $this->send($this->otherTeacher, $this->student, $this->parent)->assertSessionHasErrors('recipient');
        $this->send($this->teacher, $this->classmate, $this->parent)->assertSessionHasErrors('recipient');
        $this->send($this->parent, $this->student, $this->otherTeacher)->assertSessionHasErrors('recipient');
        $this->send($this->parent, $this->classmate, $this->teacher)->assertSessionHasErrors('recipient');

        // Students have no messages.
        $this->actingInSchool($this->studentUser, $this->school)->get('/messages')->assertNotFound();
        $this->send($this->studentUser, $this->student, $this->teacher)->assertNotFound();

        $this->send($this->teacher, $this->student, $this->parent)->assertRedirect();
        $conversation = $this->conversation();

        $this->actingInSchool($this->otherTeacher, $this->school)->get("/messages/{$conversation->id}")->assertNotFound();
        $this->actingInSchool($this->otherTeacher, $this->school)->post("/messages/{$conversation->id}", ['body' => 'Hi'])->assertNotFound();

        // An admin can write to any verified parent, but cannot read others' conversations unless one is reported.
        $this->send($this->admin, $this->student, $this->parent, 'From the office.')->assertRedirect();
        $this->actingInSchool($this->admin, $this->school)->get("/messages/{$conversation->id}")->assertNotFound();
        $this->assertSame(2, $this->inSchool($this->school)->run($this->school, fn () => Conversation::count()));
    }

    public function test_access_ends_when_the_link_or_class_changes(): void
    {
        $link = $this->link($this->student);
        $this->send($this->teacher, $this->student, $this->parent)->assertRedirect();
        $conversation = $this->conversation();

        // The teacher no longer teaches the class: history stays, replies stop.
        $this->offering->update(['teacher_membership_id' => $this->membershipOf($this->otherTeacher, $this->school)->id]);
        $this->actingInSchool($this->teacher, $this->school)->get("/messages/{$conversation->id}")
            ->assertOk()->assertSee('You can no longer send messages in this conversation.');
        $this->actingInSchool($this->teacher, $this->school)->post("/messages/{$conversation->id}", ['body' => 'Hi'])->assertForbidden();

        // The guardian link is no longer verified: the parent loses the conversation.
        $this->inSchool($this->school)->run($this->school, fn () => $link->update(['verified_at' => null]));
        $this->actingInSchool($this->parent, $this->school)->get("/messages/{$conversation->id}")->assertNotFound();
    }

    public function test_reported_message_is_reviewed_and_hidden(): void
    {
        $this->link($this->student);
        $this->send($this->teacher, $this->student, $this->parent, 'Rude words here.')->assertRedirect();
        $conversation = $this->conversation();
        $message = $this->inSchool($this->school)->run($this->school, fn () => Message::firstOrFail());

        // The sender cannot report their own message.
        $this->actingInSchool($this->teacher, $this->school)->post("/messages/{$conversation->id}/{$message->id}/report", ['reason' => 'x'])->assertForbidden();

        $this->actingInSchool($this->parent, $this->school)->post("/messages/{$conversation->id}/{$message->id}/report", ['reason' => 'Not polite'])->assertRedirect();
        $this->actingInSchool($this->parent, $this->school)->get("/messages/{$conversation->id}")->assertSee('You reported this message.');
        $this->assertTrue(DatabaseNotification::where('notifiable_id', $this->admin->id)->where('data', 'like', '%reported%')->exists());

        $this->actingInSchool($this->teacher, $this->school)->get('/messages/reports')->assertNotFound();
        $this->actingInSchool($this->admin, $this->school)->get('/messages/reports')->assertOk()->assertSee('Not polite')->assertSee('Rude words here.');
        $this->actingInSchool($this->admin, $this->school)->get("/messages/{$conversation->id}")->assertOk()->assertSee('Rude words here.');

        $report = $this->inSchool($this->school)->run($this->school, fn () => MessageReport::firstOrFail());
        $this->actingInSchool($this->admin, $this->school)->post("/messages/reports/{$report->id}", ['action' => 'hide'])->assertSessionHasErrors('note');
        $this->actingInSchool($this->admin, $this->school)->post("/messages/reports/{$report->id}", ['action' => 'hide', 'note' => 'Unkind'])->assertRedirect();

        $this->assertSame(MessageReport::HIDDEN, $report->refresh()->status);
        $this->actingInSchool($this->parent, $this->school)->get("/messages/{$conversation->id}")
            ->assertOk()->assertSee('This message was hidden by the school.')->assertDontSee('Rude words here.');
        $this->actingInSchool($this->admin, $this->school)->get("/messages/{$conversation->id}")->assertSee('Hidden: Unkind');
    }
}

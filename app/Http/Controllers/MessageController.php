<?php

namespace App\Http\Controllers;

use App\Domains\Communication\Actions\SendMessage;
use App\Domains\Communication\MessagingAccess;
use App\Domains\Communication\Models\Conversation;
use App\Domains\Communication\Models\ConversationParticipant;
use App\Domains\Communication\Models\Message;
use App\Domains\Communication\Models\MessageReport;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\View\View;

/**
 * Messages between staff and guardians (Decision #68). Every action checks
 * MessagingAccess; while messaging is off the pages answer 404.
 */
class MessageController extends Controller
{
    public function __construct(private readonly MessagingAccess $access) {}

    public function index(Request $request): View
    {
        abort_unless($this->access->canUse(), 404);

        $conversations = Conversation::whereHas('participants', fn ($q) => $q->where('user_id', $request->user()->id))
            ->whereNotNull('last_message_at')
            ->with(['student', 'participants.user'])
            ->orderByDesc('last_message_at')
            ->paginate(20);

        return view('messages.index', [
            'conversations' => $conversations,
            'canStart' => $this->access->isStaffSender() || $this->access->contacts($request->user())->isNotEmpty(),
            'openReports' => $this->access->isReviewer() ? MessageReport::where('status', MessageReport::OPEN)->count() : null,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($this->access->canUse(), 404);

        $student = $request->filled('student') ? Student::find($request->integer('student')) : null;

        return view('messages.create', [
            'contacts' => $this->access->contacts($request->user(), $student),
            'student' => $student,
            'isStaff' => $this->access->isStaffSender(),
        ]);
    }

    public function store(Request $request, SendMessage $send): RedirectResponse
    {
        abort_unless($this->access->canUse(), 404);

        $data = $request->validate([
            'recipient' => ['required', 'string', 'regex:/^\d+:\d+$/'],
            'body' => ['required', 'string', 'max:'.Message::MAX_LENGTH],
        ]);

        [$studentId, $userId] = array_map('intval', explode(':', $data['recipient']));
        $student = Student::find($studentId);
        $recipient = User::find($userId);

        if ($student === null || $recipient === null || ! $this->access->canStart($request->user(), $student, $recipient)) {
            return back()->withInput()->withErrors(['recipient' => __('You cannot send a message to this person.')]);
        }

        $role = $this->access->staffCanMessageAbout($student) ? ConversationParticipant::STAFF : ConversationParticipant::GUARDIAN;
        $conversation = $send->start($request->user(), $role, $student, $recipient, $data['body']);

        return redirect()->route('messages.show', $conversation)->with('status', __('Message sent.'));
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $conversation->load(['student', 'participants.user']);
        abort_unless($this->access->canRead($request->user(), $conversation), 404);

        $me = $conversation->participant($request->user());
        if ($me !== null) {
            $me->update(['last_read_at' => now()]);
            ViewFacade::share('unreadMessages', $this->access->unreadCount($request->user()));
        }

        $messages = $conversation->messages()->with('sender')->oldest()->oldest('id')->get();

        return view('messages.show', [
            'conversation' => $conversation,
            'messages' => $messages,
            'me' => $me,
            'other' => $me ? $conversation->otherParticipant($request->user()) : null,
            'canReply' => $this->access->canReply($request->user(), $conversation),
            'reportedIds' => MessageReport::whereIn('message_id', $messages->pluck('id'))->where('reported_by_user_id', $request->user()->id)->pluck('message_id'),
            'isReviewer' => $me === null,
        ]);
    }

    public function reply(Request $request, Conversation $conversation, SendMessage $send): RedirectResponse
    {
        $conversation->load(['student', 'participants.user']);
        abort_unless($this->access->canRead($request->user(), $conversation), 404);
        abort_unless($this->access->canReply($request->user(), $conversation), 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:'.Message::MAX_LENGTH]]);
        $send->reply($request->user(), $conversation, $data['body']);

        return redirect()->route('messages.show', $conversation)->with('status', __('Message sent.'));
    }

    public function report(Request $request, Conversation $conversation, Message $message): RedirectResponse
    {
        $conversation->load(['student', 'participants.user']);
        abort_unless($message->conversation_id === $conversation->id, 404);
        abort_unless($this->access->canRead($request->user(), $conversation) && $conversation->participant($request->user()) !== null, 404);
        abort_if($message->sender_user_id === $request->user()->id, 403);

        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $report = MessageReport::firstOrCreate(
            ['message_id' => $message->id, 'reported_by_user_id' => $request->user()->id],
            ['reason' => $data['reason']],
        );

        if ($report->wasRecentlyCreated) {
            $this->notifyReviewers();
        }

        return back()->with('status', __('Thank you. The school will review this message.'));
    }

    public function reports(): View
    {
        abort_unless($this->access->enabled() && $this->access->isReviewer(), 404);

        $with = ['message.sender', 'message.conversation.student', 'reporter'];

        return view('messages.reports', [
            'open' => MessageReport::where('status', MessageReport::OPEN)->with($with)->oldest()->get(),
            'resolved' => MessageReport::where('status', '!=', MessageReport::OPEN)->with($with)->latest('resolved_at')->limit(20)->get(),
        ]);
    }

    public function resolve(Request $request, MessageReport $report): RedirectResponse
    {
        abort_unless($this->access->enabled() && $this->access->isReviewer(), 404);
        abort_unless($report->status === MessageReport::OPEN, 404);

        $data = $request->validate([
            'action' => ['required', 'in:hide,dismiss'],
            'note' => ['nullable', 'required_if:action,hide', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $report, $data) {
            $resolved = ['resolved_by_user_id' => $request->user()->id, 'resolved_at' => now(), 'resolution_note' => $data['note'] ?? null];

            if ($data['action'] === 'hide') {
                $report->message->update([
                    'status' => Message::HIDDEN,
                    'hidden_by_user_id' => $request->user()->id,
                    'hidden_at' => now(),
                    'hidden_reason' => $data['note'],
                ]);

                // Every open report about the same message is settled with it.
                MessageReport::where('message_id', $report->message_id)->where('status', MessageReport::OPEN)
                    ->update($resolved + ['status' => MessageReport::HIDDEN]);
            } else {
                $report->update($resolved + ['status' => MessageReport::DISMISSED]);
            }
        });

        return back()->with('status', $data['action'] === 'hide' ? __('Message hidden.') : __('Report dismissed.'));
    }

    private function notifyReviewers(): void
    {
        $school = app(CurrentSchool::class)->require();

        $reviewers = SchoolMembership::where('membership_status', MembershipStatus::Active)
            ->with('user')
            ->get()
            ->filter(fn (SchoolMembership $m) => $m->hasPermission('messages.review'))
            ->map->user;

        Notification::send($reviewers, new SchoolNotification(
            $school->id,
            $school->name,
            SchoolNotification::KIND_MESSAGE,
            'A message was reported',
            'Someone reported a message. Review it and hide it if needed.',
            route('messages.reports'),
        ));
    }
}

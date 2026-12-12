<x-layouts.app :title="__('Reported messages')">
    <p class="mb-4 text-sm"><a href="{{ route('messages.index') }}" class="text-indigo-700 hover:underline">← {{ __('Messages') }}</a></p>

    @if ($open->isEmpty())
        <x-empty-state :title="__('No open reports')">{{ __('Messages that parents or staff report appear here.') }}</x-empty-state>
    @else
        <div class="space-y-4">
            @foreach ($open as $report)
                <x-panel>
                    <p class="text-sm text-slate-600">
                        {{ __(':reporter reported a message from :sender about :student', ['reporter' => $report->reporter?->name ?? __('Former member'), 'sender' => $report->message->sender?->name ?? __('Former member'), 'student' => $report->message->conversation->student->fullName()]) }}
                        · {{ $currentSchool->local($report->created_at, 'M j, H:i') }}
                    </p>
                    <p class="mt-2 text-sm"><span class="font-medium">{{ __('Reason:') }}</span> {{ $report->reason }}</p>
                    <blockquote class="mt-2 whitespace-pre-line break-words border-l-4 border-slate-200 pl-3 text-sm text-slate-800">{{ $report->message->body }}</blockquote>
                    <p class="mt-2 text-sm"><a href="{{ route('messages.show', $report->message->conversation_id) }}" class="text-indigo-700 hover:underline">{{ __('Open the conversation') }}</a></p>
                    <form method="POST" action="{{ route('messages.reports.resolve', $report) }}" class="mt-3 flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="note" maxlength="255" placeholder="{{ __('Reason for hiding (required to hide)') }}" class="min-w-0 flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <button name="action" value="hide" class="rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-700">{{ __('Hide message') }}</button>
                        <button name="action" value="dismiss" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50">{{ __('Dismiss') }}</button>
                    </form>
                    @error('note') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </x-panel>
            @endforeach
        </div>
    @endif

    @if ($resolved->isNotEmpty())
        <h2 class="mb-3 mt-8 font-semibold">{{ __('Recently resolved') }}</h2>
        <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white text-sm">
            @foreach ($resolved as $report)
                <li class="px-4 py-2">
                    <a href="{{ route('messages.show', $report->message->conversation_id) }}" class="text-indigo-700 hover:underline">{{ $report->message->conversation->student->fullName() }}</a>
                    · {{ $report->status === \App\Domains\Communication\Models\MessageReport::HIDDEN ? __('Hidden') : __('Dismissed') }}
                    @if ($report->resolution_note) · {{ $report->resolution_note }} @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>

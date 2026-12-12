<x-layouts.app :title="__('New message')">
    <p class="mb-4 text-sm"><a href="{{ route('messages.index') }}" class="text-indigo-700 hover:underline">← {{ __('Messages') }}</a></p>

    @if ($contacts->isEmpty())
        <x-empty-state :title="__('No one to message')">
            @if ($isStaff)
                {{ __('You can message the verified parents of students in your classes who have an account. Staff who can see all students can also start from a student\'s page.') }}
            @else
                {{ __('You can message the teachers of your children\'s classes once the school has verified your link to them.') }}
            @endif
        </x-empty-state>
    @else
        <form method="POST" action="{{ route('messages.store') }}" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            @csrf
            <x-select :label="__('To')" name="recipient" :placeholder="__('Choose…')" required>
                @foreach ($contacts->groupBy(fn ($c) => $c['student']->id) as $group)
                    <optgroup label="{{ __('About :student', ['student' => $group->first()['student']->fullName()]) }}">
                        @foreach ($group as $contact)
                            @php($value = $contact['student']->id.':'.$contact['user']->id)
                            <option value="{{ $value }}" @selected(old('recipient', $contacts->count() === 1 ? $value : null) === $value)>{{ $contact['user']->name }} ({{ $contact['detail'] }})</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </x-select>
            <x-textarea :label="__('Message')" name="body" rows="6" maxlength="{{ \App\Domains\Communication\Models\Message::MAX_LENGTH }}" required />
            <p class="text-xs text-slate-500">{{ __('Be respectful. School admins can read a conversation if a message in it is reported.') }}</p>
            <x-button>{{ __('Send') }}</x-button>
        </form>
    @endif
</x-layouts.app>

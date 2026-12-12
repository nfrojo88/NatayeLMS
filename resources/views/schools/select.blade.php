<x-layouts.guest :title="__('Choose a school')">
    @if ($memberships->isEmpty())
        <p class="text-sm text-slate-600">{{ __('You do not have access to any school right now.') }}</p>
    @else
        <ul class="space-y-2">
            @foreach ($memberships as $membership)
                <li>
                    <form method="POST" action="{{ route('schools.select.store') }}">
                        @csrf
                        <input type="hidden" name="school_id" value="{{ $membership->school_id }}">
                        <button type="submit" class="w-full rounded-md border border-slate-200 px-4 py-3 text-left hover:border-indigo-400 hover:bg-indigo-50">
                            <span class="block font-medium">{{ $membership->school->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $membership->school->city ?? $membership->school->code }}</span>
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.guest>

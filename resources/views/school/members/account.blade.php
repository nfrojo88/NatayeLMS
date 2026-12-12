<x-layouts.app :title="$membership->user->name">
    <p class="mb-4 text-sm"><a href="{{ url()->previous() }}" class="text-indigo-700 hover:underline">← {{ __('Back') }}</a></p>
    <div class="max-w-3xl">
        @include('school.members._account_help', ['membership' => $membership])
    </div>
</x-layouts.app>

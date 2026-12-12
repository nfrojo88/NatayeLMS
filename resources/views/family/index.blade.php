<x-layouts.app :title="__('My children')">
    @if ($links->isEmpty())
        <x-empty-state :title="__('No children linked yet')">{{ __('Once the school verifies that you are a child\'s parent or guardian, the child appears here. Please contact the school office.') }}</x-empty-state>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($links as $link)
                <a href="{{ route('family.show', $link->student) }}" class="block rounded-xl border border-slate-200 bg-white p-5 hover:border-indigo-300">
                    <p class="font-semibold">{{ $link->student->fullName() }}</p>
                    <p class="text-sm text-slate-500">{{ $link->relationship }}</p>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.app>

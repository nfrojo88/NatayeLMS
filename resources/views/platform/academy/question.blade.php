<x-layouts.app :title="__('Edit question')" :subtitle="$question->set->title">
    <p class="mb-4 text-sm"><a href="{{ route('platform.academy.sets.show', $question->set) }}" class="text-indigo-700 hover:underline">← {{ $question->set->title }}</a></p>
    <div class="max-w-2xl space-y-6">
        <x-panel>
            <form method="POST" action="{{ route('platform.academy.questions.update', $question) }}" class="space-y-4">
                @csrf
                @method('PUT')
                @include('platform.academy.question-fields', ['question' => $question])
                <x-field :label="__('Order')" name="sequence" type="number" min="1" max="999" :value="$question->sequence" required />
                <x-button>{{ __('Save question') }}</x-button>
            </form>
        </x-panel>
        <form method="POST" action="{{ route('platform.academy.questions.destroy', $question) }}" data-confirm="{{ __('Delete this question?') }}">
            @csrf
            @method('DELETE')
            <x-button variant="danger" size="sm">{{ __('Delete question') }}</x-button>
        </form>
    </div>
</x-layouts.app>

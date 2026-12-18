<x-layouts.app :title="$title" :subtitle="__('Books borrowed from the school library and when they are due back.')">
    @if ($back)
        <p class="mb-4 text-sm"><a href="{{ $back[0] }}" class="text-indigo-700 hover:underline">← {{ $back[1] }}</a></p>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :title="__('Borrowed books')">
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($loans as $loan)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span>
                            <span class="font-medium">{{ $loan->book->title }}</span>
                            @if ($loan->book->author)<span class="text-xs text-slate-500"> · {{ $loan->book->author }}</span>@endif
                            <span class="block text-xs text-slate-500">{{ __('Lent :date', ['date' => $loan->lent_on->translatedFormat('M j')]) }}</span>
                        </span>
                        @if ($loan->returned_on)
                            <x-badge>{{ __('Returned :date', ['date' => $loan->returned_on->translatedFormat('M j')]) }}</x-badge>
                        @elseif ($loan->isOverdue($today))
                            <x-badge color="red">{{ __('Overdue since :date', ['date' => $loan->due_on->translatedFormat('M j')]) }}</x-badge>
                        @else
                            <x-badge color="indigo">{{ __('Due :date', ['date' => $loan->due_on->translatedFormat('D, M j')]) }}</x-badge>
                        @endif
                    </li>
                @empty
                    <li class="py-2 text-slate-500">{{ __('No library books borrowed yet.') }}</li>
                @endforelse
            </ul>
        </x-panel>

        @if ($catalogue)
            <x-panel :title="__('Find a book')">
                <form method="GET" class="mb-3 flex flex-wrap items-end gap-3">
                    <x-field :label="__('Search')" name="q" :value="$q" :placeholder="__('Title, author, ISBN or category')" />
                    <x-button>{{ __('Search') }}</x-button>
                </form>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($books as $book)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>
                                <span class="font-medium">{{ $book->title }}</span>
                                <span class="block text-xs text-slate-500">{{ collect([$book->author, $book->category, $book->shelf ? __('Shelf :shelf', ['shelf' => $book->shelf]) : null])->filter()->join(' · ') }}</span>
                            </span>
                            @if ($book->available() > 0)
                                <x-badge color="green">{{ __('On the shelf') }}</x-badge>
                            @else
                                <x-badge color="amber">{{ __('All on loan') }}</x-badge>
                            @endif
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No books found') }}</li>
                    @endforelse
                </ul>
                <div class="mt-3">{{ $books->links() }}</div>
                <p class="mt-3 text-xs text-slate-500">{{ __('To borrow a book, take your ID card to the library.') }}</p>
            </x-panel>
        @endif
    </div>
</x-layouts.app>

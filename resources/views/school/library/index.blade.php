<x-layouts.app :title="__('Library')" :subtitle="__('Keep the list of books, lend them to students and see what is overdue.')">
    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-surface p-4">
            <span class="block text-2xl font-semibold tabular-nums">{{ $counts['titles'] }}</span>
            <span class="text-sm text-slate-600">{{ __('Titles') }}</span>
        </div>
        <a href="{{ route('school.library.loans') }}" class="rounded-xl border border-slate-200 bg-surface p-4 hover:border-indigo-400">
            <span class="block text-2xl font-semibold tabular-nums">{{ $counts['out'] }}</span>
            <span class="text-sm text-slate-600">{{ __('On loan') }}</span>
        </a>
        <a href="{{ route('school.library.loans', ['overdue' => 1]) }}" class="rounded-xl border bg-surface p-4 hover:border-indigo-400 {{ $counts['overdue'] > 0 ? 'border-red-300' : 'border-slate-200' }}">
            <span class="block text-2xl font-semibold tabular-nums {{ $counts['overdue'] > 0 ? 'text-red-700' : '' }}">{{ $counts['overdue'] }}</span>
            <span class="text-sm text-slate-600">{{ __('Overdue') }}</span>
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <x-field :label="__('Search')" name="q" :value="$q" :placeholder="__('Title, author, ISBN or category')" />
                <x-button>{{ __('Search') }}</x-button>
            </form>

            @if ($books->isEmpty())
                <x-empty-state icon="book" :title="$q === '' ? __('No books yet') : __('No books found')">{{ $q === '' ? __('Add the books in your library, with the number of copies of each.') : __('Try another word.') }}</x-empty-state>
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-2">{{ __('Title') }}</th>
                                <th class="px-4 py-2">{{ __('Category') }}</th>
                                <th class="px-4 py-2">{{ __('Shelf') }}</th>
                                <th class="px-4 py-2 text-right">{{ __('Available') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($books as $book)
                                <tr>
                                    <td class="px-4 py-2">
                                        <a href="{{ route('school.library.books.show', $book) }}" class="font-medium text-indigo-700 hover:underline">{{ $book->title }}</a>
                                        @if ($book->author)<span class="block text-xs text-slate-500">{{ $book->author }}</span>@endif
                                    </td>
                                    <td class="px-4 py-2 text-slate-600">{{ $book->category }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $book->shelf }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">
                                        <x-badge :color="$book->available() > 0 ? 'green' : 'amber'">{{ __(':available of :copies', ['available' => $book->available(), 'copies' => $book->copies]) }}</x-badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $books->links() }}
            @endif
        </div>

        <x-panel :title="__('Add a book')">
            <form method="POST" action="{{ route('school.library.books.store') }}" class="space-y-4">
                @csrf
                @include('school.library.book-fields', ['book' => null])
                <x-button>{{ __('Add') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>

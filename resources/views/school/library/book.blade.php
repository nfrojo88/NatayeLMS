<x-layouts.app :title="$book->title" :subtitle="collect([$book->author, $book->category, $book->shelf ? __('Shelf :shelf', ['shelf' => $book->shelf]) : null])->filter()->join(' · ')">
    <p class="mb-4 text-sm"><a href="{{ route('school.library.index') }}" class="text-indigo-700 hover:underline">← {{ __('Library') }}</a></p>
    @error('book') <p class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p> @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="__('Lend a copy')">
                @php($available = max(0, $book->copies - $book->on_loan_count))
                <p class="mb-3 text-sm text-slate-600">{{ __(':available of :copies copies on the shelf.', ['available' => $available, 'copies' => $book->copies]) }}</p>
                @if ($book->archived_at)
                    <p class="text-sm text-slate-500">{{ __('This book has been removed from the library.') }}</p>
                @elseif ($available > 0)
                    <form method="POST" action="{{ route('school.library.books.lend', $book) }}" class="flex flex-wrap items-start gap-3">
                        @csrf
                        <x-field :label="__('Admission number')" name="admission_number" required maxlength="50" :hint="__('On the student\'s ID card.')" />
                        <x-field :label="__('Return by')" name="due_on" type="date" :value="$defaultDue" required />
                        <div class="pt-7"><x-button>{{ __('Lend') }}</x-button></div>
                    </form>
                @else
                    <p class="text-sm text-amber-700">{{ __('Every copy of this book is on loan.') }}</p>
                @endif
            </x-panel>

            <x-panel :title="__('Loans')">
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($loans as $loan)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>
                                <span class="font-medium">{{ $loan->student->fullName() }}</span>
                                <span class="text-xs text-slate-500">{{ $loan->student->admission_number }}</span>
                                <span class="block text-xs text-slate-500">
                                    {{ __('Lent :date', ['date' => $loan->lent_on->translatedFormat('M j')]) }} ·
                                    @if ($loan->returned_on)
                                        {{ __('Returned :date', ['date' => $loan->returned_on->translatedFormat('M j')]) }}
                                    @else
                                        {{ __('Due :date', ['date' => $loan->due_on->translatedFormat('M j')]) }}
                                    @endif
                                </span>
                            </span>
                            @if (! $loan->returned_on)
                                <span class="flex items-center gap-3">
                                    @if ($loan->isOverdue($today))
                                        <x-badge color="red">{{ trans_choice('{1} :count day late|[2,*] :count days late', $loan->daysOverdue($today)) }}</x-badge>
                                    @endif
                                    <form method="POST" action="{{ route('school.library.loans.return', $loan) }}">
                                        @csrf
                                        <button class="text-xs font-medium text-indigo-700 hover:underline">{{ __('Mark returned') }}</button>
                                    </form>
                                </span>
                            @endif
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('This book has not been lent yet.') }}</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>

        @unless ($book->archived_at)
            <div class="space-y-6">
                <x-panel :title="__('Edit book')">
                    <form method="POST" action="{{ route('school.library.books.update', $book) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        @include('school.library.book-fields', ['book' => $book])
                        <x-button>{{ __('Save') }}</x-button>
                    </form>
                </x-panel>
                <form method="POST" action="{{ route('school.library.books.destroy', $book) }}" data-confirm="{{ __('Remove :title from the library?', ['title' => $book->title]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm text-red-700 hover:underline">{{ __('Remove from the library') }}</button>
                </form>
            </div>
        @endunless
    </div>
</x-layouts.app>

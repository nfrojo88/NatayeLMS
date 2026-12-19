@php use App\Domains\Fees\Fees; @endphp
<x-layouts.app :title="__('School fees')" :subtitle="__('Charge fees to a grade or the whole school, record what families pay and give receipts.')">
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @include('school.fees._stat', ['label' => __('Billed this year'), 'value' => Fees::money($billed), 'hint' => $year?->name])
        @include('school.fees._stat', ['label' => __('Collected this year'), 'value' => Fees::money($collected), 'hint' => $billed > 0 ? __(':percent% of what was billed', ['percent' => (int) round(100 * $collected / $billed)]) : null])
        @include('school.fees._stat', ['label' => __('Still owed'), 'value' => Fees::money($owed), 'hint' => trans_choice('{0} No family owes anything|{1} :count student|[2,*] :count students', $owingCount), 'href' => route('school.fees.owing')])
        @include('school.fees._stat', ['label' => __('Overdue'), 'value' => Fees::money($overdue), 'hint' => __('Past the due date'), 'href' => route('school.fees.owing', ['overdue' => 1])])
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="__('Take a payment')">
                <form method="POST" action="{{ route('school.fees.find') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="min-w-48 flex-1">
                        <x-field :label="__('Admission number')" name="admission_number" required autofocus />
                    </div>
                    <x-button>{{ __('Open account') }}</x-button>
                </form>
                <p class="mt-3 text-sm text-slate-600">
                    <a href="{{ route('school.fees.payments') }}" class="text-indigo-700 hover:underline">{{ __('Today\'s payments') }}</a>:
                    {{ trans_choice('{0} none yet|{1} :count payment, :total|[2,*] :count payments, :total', $todayCount, ['total' => Fees::money($todayTotal)]) }}
                </p>
            </x-panel>

            <div>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Fees') }}</h2>
                    @if ($years->count() > 1)
                        <form method="GET" class="flex items-center gap-2 text-sm">
                            <select name="year" class="input py-1.5 pr-8" aria-label="{{ __('Academic year') }}">
                                @foreach ($years as $y)
                                    <option value="{{ $y->id }}" @selected($y->id === $year?->id)>{{ $y->name }}</option>
                                @endforeach
                            </select>
                            <x-button variant="secondary" size="sm">{{ __('Show') }}</x-button>
                        </form>
                    @endif
                </div>
                <div class="space-y-3">
                    @forelse ($charges as $charge)
                        <a href="{{ route('school.fees.charges.show', $charge) }}" class="card block p-4 text-sm hover:border-indigo-300">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ $charge->name }}</span>
                                <span class="font-semibold tabular-nums">{{ Fees::money($charge->amount_birr) }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ collect([$charge->audience(), __('Due :date', ['date' => $charge->due_on->translatedFormat('M j, Y')]), trans_choice('{0} no students billed|{1} :count student billed|[2,*] :count students billed', $charge->bills_count)])->join(' · ') }}</p>
                        </a>
                    @empty
                        <x-empty-state icon="banknotes" :title="__('No fees yet')">{{ __('Create the first fee, for example the registration fee or the tuition for the first term. Every student in the grade gets a bill.') }}</x-empty-state>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <x-panel :title="__('New fee')">
                @if ($year === null)
                    <p class="text-sm text-slate-600">{{ __('Set up an academic year first.') }}</p>
                @else
                    <form method="POST" action="{{ route('school.fees.charges.store') }}" class="space-y-4">
                        @csrf
                        <x-select :label="__('Academic year')" name="academic_year_id" required>
                            @foreach ($years as $y)
                                <option value="{{ $y->id }}" @selected((int) old('academic_year_id', $year->id) === $y->id)>{{ $y->name }}</option>
                            @endforeach
                        </x-select>
                        <x-field :label="__('Name')" name="name" maxlength="100" required :value="old('name')" :hint="__('For example: Tuition · Term 1, Registration, Uniform.')" />
                        <x-select :label="__('Who pays')" name="grade_id" :placeholder="__('Every grade')">
                            @foreach ($grades as $grade)
                                <option value="{{ $grade->id }}" @selected((int) old('grade_id') === $grade->id)>{{ $grade->name }}</option>
                            @endforeach
                        </x-select>
                        <x-field :label="__('Amount per student (Birr)')" name="amount_birr" type="number" min="1" max="{{ Fees::MAX_AMOUNT }}" required :value="old('amount_birr')" />
                        <x-field :label="__('Due date')" name="due_on" type="date" required :value="old('due_on', $defaultDue)" />
                        <p class="text-xs text-slate-500">{{ __('Every student enrolled in that year and grade gets a bill, and their families get a notice.') }}</p>
                        <x-button>{{ __('Create fee') }}</x-button>
                    </form>
                @endif
            </x-panel>

            <x-panel :title="__('How families pay')">
                <form method="POST" action="{{ route('school.fees.instructions') }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <x-textarea :label="__('Shown to families on their fees page')" name="fees_instructions" rows="4" maxlength="{{ \App\Http\Controllers\School\FeeController::INSTRUCTIONS_MAX }}" :value="$instructions" :hint="__('For example the bank account, the Telebirr number and the office hours.')" />
                    <x-button variant="secondary">{{ __('Save') }}</x-button>
                </form>
            </x-panel>
        </div>
    </div>
</x-layouts.app>

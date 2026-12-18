<x-layouts.print :title="__('Student ID cards') . ' · ' . $label" :subtitle="trans_choice(':count card|:count cards', $cards->count(), ['count' => $cards->count()])" :back="$back">
    @if ($canContacts)
        <x-slot:toolbar>
            <a href="{{ request()->fullUrlWithQuery(['contacts' => $withContacts ? null : 1]) }}" class="btn btn-secondary btn-sm">
                {{ $withContacts ? __('Hide parent phone') : __('Show parent phone') }}
            </a>
        </x-slot:toolbar>
    @endif

    <style>
        .id-grid { display: grid; grid-template-columns: repeat(2, 85.6mm); gap: 4mm 6mm; justify-content: center; }
        .id-card { width: 85.6mm; height: 54mm; break-inside: avoid; overflow: hidden; border: 1px solid #94A3B8; border-radius: 3mm; display: flex; flex-direction: column; background: #fff; }
        .id-card .qr svg { width: 17mm; height: 17mm; }
        @media print { .sheet header { display: none; } }
    </style>

    @if ($cards->isEmpty())
        <p class="text-sm text-slate-600">{{ __('No students are enrolled in this section.') }}</p>
    @else
        <div class="id-grid">
            @foreach ($cards as $card)
                @php($student = $card['student'])
                <div class="id-card">
                    <div class="flex items-center gap-2 bg-[#0A1A3A] px-3 py-1.5 text-white" style="-webkit-print-color-adjust: exact; print-color-adjust: exact">
                        @if ($school->logo_path)
                            <img src="{{ route('school.logo') }}" alt="" class="h-6 w-6 rounded bg-white object-contain p-0.5">
                        @endif
                        <div class="min-w-0 leading-tight">
                            <p class="truncate text-[10px] font-bold uppercase tracking-wide">{{ $school->name }}</p>
                            <p class="text-[8px] opacity-80">{{ __('Student ID card') }}</p>
                        </div>
                    </div>
                    <div class="flex flex-1 gap-2.5 px-3 py-2">
                        @if ($student->photo_path)
                            <img src="{{ route('school.students.photo', ['student' => $student, 'v' => $student->updated_at?->timestamp]) }}" alt="" class="h-[26mm] w-[21mm] shrink-0 rounded border border-slate-300 object-cover">
                        @else
                            <span class="flex h-[26mm] w-[21mm] shrink-0 items-center justify-center rounded border border-dashed border-slate-400 text-center text-[8px] text-slate-500">{{ __('Photo') }}</span>
                        @endif
                        <div class="min-w-0 flex-1 text-[9px] leading-snug">
                            <p class="text-[11px] font-bold leading-tight">{{ $student->fullName() }}</p>
                            <p class="mt-1"><span class="text-slate-500">{{ __('Admission number') }}:</span> <span class="font-semibold tabular-nums">{{ $student->admission_number }}</span></p>
                            <p><span class="text-slate-500">{{ __('Class') }}:</span> {{ $card['section'] ?? '—' }}</p>
                            @if ($card['year'])
                                <p><span class="text-slate-500">{{ __('Year') }}:</span> {{ $card['year'] }}</p>
                            @endif
                            @if ($card['contact'])
                                <p><span class="text-slate-500">{{ __('Parent') }}:</span> <span class="tabular-nums">{{ $card['contact']->phone }}</span></p>
                            @endif
                        </div>
                        <div class="qr shrink-0 self-end" aria-hidden="true">{!! $card['qr'] !!}</div>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 px-3 py-1 text-[8px] text-slate-500">
                        <span>@if ($card['validUntil']){{ __('Valid until :date', ['date' => $card['validUntil']]) }}@endif</span>
                        <span>{{ $school->phone }}</span>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="no-print mt-6 text-xs text-slate-500">{{ __('Cards are 85.6 × 54 mm, the size of a bank card. Print at 100% (no "fit to page"). The QR code holds only the school code and the admission number.') }}</p>
    @endif
</x-layouts.print>

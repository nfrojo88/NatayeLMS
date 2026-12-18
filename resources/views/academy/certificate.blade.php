<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>{{ __('Certificate') }} · {{ $certificate->course_title }} · {{ config('app.name') }}</title>
    @include('components.layouts.partials.head')
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            .no-print { display: none !important; }
            html, body { background: #fff !important; min-height: 0 !important; }
            /* A4 landscape less the 10 mm margins, so it always fits on one page. */
            .certificate { width: 277mm !important; height: 188mm !important; max-width: none !important; aspect-ratio: auto !important; margin: 0 !important; padding: 2mm !important; box-shadow: none !important; overflow: hidden; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased print:bg-white">
    <div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-3 px-4 py-3">
            <a href="{{ route('academy.certificates.index') }}" class="text-sm font-medium text-indigo-700 hover:underline">← {{ __('Back') }}</a>
            <button type="button" data-print class="btn btn-primary btn-sm ml-auto">
                <x-icon name="document" class="h-4 w-4" /> {{ __('Print or save as PDF') }}
            </button>
        </div>
    </div>

    <main class="certificate mx-auto my-8 aspect-[297/210] w-full max-w-5xl bg-white p-3 shadow-lg">
        <div class="flex h-full flex-col items-center justify-between rounded border-[6px] border-double border-[#0A1A3A] px-10 py-8 text-center">
            <div class="flex flex-col items-center">
                <x-logo-mark class="h-16 w-16" />
                <p class="mt-2 text-sm font-semibold uppercase tracking-[0.3em] text-slate-600">{{ __('Nataye Academy') }}</p>
            </div>
            <div>
                <p class="text-4xl font-extrabold tracking-tight text-[#0A1A3A] sm:text-5xl">{{ __('Certificate of completion') }}</p>
                <p class="mt-6 text-base text-slate-600">{{ __('This certifies that') }}</p>
                <p class="mt-2 border-b-2 border-slate-300 px-8 pb-2 text-3xl font-bold text-slate-900 sm:text-4xl">{{ $certificate->student_name }}</p>
                <p class="mt-4 text-base text-slate-600">{{ __('has finished every lesson of') }}</p>
                <p class="mt-2 text-2xl font-semibold text-indigo-800">{{ $certificate->course_title }}</p>
                <p class="mt-1 text-sm text-slate-500">
                    {{ collect([$certificate->course?->exam_level->label(), trans_choice('{1} :count lesson|[2,*] :count lessons', $certificate->lessons)])->filter()->join(' · ') }}
                </p>
            </div>
            <div class="grid w-full grid-cols-2 items-end gap-6 text-left text-sm">
                <div>
                    <p class="font-semibold text-slate-900">{{ $certificate->issued_at->setTimezone(\App\Domains\Academy\Academy::TIMEZONE)->translatedFormat('F j, Y') }}</p>
                    <p class="text-xs text-slate-500">{{ __('Date issued') }}</p>
                </div>
                <div class="text-right">
                    <p class="font-mono font-semibold tracking-wider text-slate-900">{{ $certificate->code }}</p>
                    <p class="text-xs text-slate-500">{{ __('Check it at :url', ['url' => preg_replace('#^https?://#', '', route('certificates.check'))]) }}</p>
                </div>
            </div>
        </div>
    </main>
</body>
</html>

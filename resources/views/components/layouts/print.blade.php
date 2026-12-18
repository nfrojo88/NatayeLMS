@props(['title', 'subtitle' => null, 'back', 'landscape' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @include('components.layouts.partials.head')
    <style>
        @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: 12mm; }
        @media print {
            .no-print { display: none !important; }
            html, body { background: #fff !important; min-height: 0 !important; }
            .sheet { margin: 0 !important; }
            .sheet { box-shadow: none !important; border: 0 !important; padding: 0 !important; max-width: none !important; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
        .sheet table { border-collapse: collapse; width: 100%; }
        .sheet th, .sheet td { border: 1px solid #94A3B8; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased print:bg-white">
    <div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-4 py-3">
            <a href="{{ $back }}" class="text-sm font-medium text-indigo-700 hover:underline">← {{ __('Back') }}</a>
            <div class="ml-auto flex flex-wrap items-center gap-3">
                {{ $toolbar ?? '' }}
                <button type="button" data-print class="btn btn-primary btn-sm">
                    <x-icon name="document" class="h-4 w-4" /> {{ __('Print or save as PDF') }}
                </button>
            </div>
        </div>
    </div>

    <main class="sheet mx-auto my-6 max-w-6xl rounded-2xl border border-slate-200 bg-white p-8 text-slate-900 shadow-sm">
        <header class="mb-5 flex items-start justify-between gap-6 border-b-2 border-slate-800 pb-3">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-slate-600">{{ isset($currentSchool) ? $currentSchool->name : __('Nataye Academy') }}</p>
                <h1 class="mt-1 text-xl font-bold">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-0.5 text-sm text-slate-700">{{ $subtitle }}</p>
                @endif
            </div>
            @if (isset($currentSchool) && $currentSchool->logo_path)
                <img src="{{ route('school.logo') }}" alt="" class="h-14 w-14 object-contain">
            @else
                <x-logo-mark class="h-12 w-12" />
            @endif
        </header>

        {{ $slot }}

        <p class="mt-6 text-[11px] text-slate-500">{{ __('Printed :date from Nataye.', ['date' => isset($currentSchool) ? $currentSchool->local(now(), 'M j, Y H:i') : now(\App\Domains\Academy\Academy::TIMEZONE)->translatedFormat('M j, Y H:i')]) }}</p>
    </main>
</body>
</html>

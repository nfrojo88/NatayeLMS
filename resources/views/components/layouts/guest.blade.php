@props(['title' => null, 'subtitle' => null])
@php($dark = request()->cookie('theme') === 'dark')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"@if ($dark) data-theme="dark"@endif>
<head>
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @include('components.layouts.partials.head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
        {{-- Brand panel (large screens). --}}
        <aside class="bg-circuit relative hidden overflow-hidden text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
            <x-logo tone="white" />
            <div class="max-w-md">
                <p class="eyebrow eyebrow-light">{{ __('Nataye learning platform') }}</p>
                <p class="mt-5 text-4xl font-extrabold leading-tight tracking-tight">{{ __('Every class, every family, one place.') }}</p>
                <p class="mt-4 text-base text-[#B9C8E6]">{{ __('Attendance, lessons, results and messages for Ethiopian schools, in English and Amharic.') }}</p>
            </div>
            <p class="text-xs text-[#9FB6DA]">© {{ now()->year }} Nataye Technology</p>
        </aside>

        <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <div class="mb-8 flex items-center justify-between gap-4">
                    <x-logo class="lg:invisible" />
                    <x-language-switcher />
                </div>
                <div class="rounded-[var(--radius-card)] border border-slate-200 bg-surface p-6 shadow-[var(--shadow-card)] sm:p-8">
                    @if ($title)
                        <h1 class="text-xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
                        @endif
                        <div class="mb-6"></div>
                    @endif
                    <x-flash />
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
</body>
</html>

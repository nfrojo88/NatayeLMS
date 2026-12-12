@props(['code', 'title', 'message'])
@php($dark = request()->cookie('theme') === 'dark')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"@if ($dark) data-theme="dark"@endif>
<head>
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @include('components.layouts.partials.head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="flex min-h-screen flex-col items-center justify-center px-6 py-16 text-center">
        <x-logo-mark class="h-14 w-14" />
        <p class="mt-8 text-7xl font-extrabold tracking-tight text-brand-gradient">{{ $code }}</p>
        <h1 class="mt-4 text-2xl font-bold tracking-tight">{{ $title }}</h1>
        <p class="mx-auto mt-3 max-w-md text-slate-500">{{ $message }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-button :href="url('/')">{{ __('Go to the start page') }}</x-button>
            {{ $slot }}
        </div>
    </main>
</body>
</html>

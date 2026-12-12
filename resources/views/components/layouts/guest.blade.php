@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <p class="mb-2 text-center text-2xl font-semibold tracking-tight text-indigo-700">Nataye LMS</p>
            <x-language-switcher class="mb-6 justify-center" />
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                @if ($title)
                    <h1 class="mb-6 text-lg font-semibold">{{ $title }}</h1>
                @endif
                <x-flash />
                {{ $slot }}
            </div>
        </div>
    </main>
</body>
</html>

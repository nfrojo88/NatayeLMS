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
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="font-semibold text-indigo-700">Nataye LMS</a>

            @isset($currentSchool)
                <span class="text-sm text-slate-600">{{ $currentSchool->name }}</span>
            @endisset

            <nav class="flex flex-1 flex-wrap items-center gap-4 text-sm">
                @isset($currentSchool)
                    <a href="{{ route('dashboard') }}" class="hover:text-indigo-700">Dashboard</a>
                    @can('students.view')
                        <a href="{{ route('school.students.index') }}" class="hover:text-indigo-700">Students</a>
                    @endcan
                    @can('academics.view')
                        <a href="{{ route('school.academics.years.index') }}" class="hover:text-indigo-700">Academics</a>
                    @endcan
                    @can('staff.view')
                        <a href="{{ route('school.staff.index') }}" class="hover:text-indigo-700">Staff</a>
                    @endcan
                    @if (Gate::any(['students.manage', 'staff.invite']))
                        <a href="{{ route('school.imports.index') }}" class="hover:text-indigo-700">Imports</a>
                    @endif
                    @can('school.settings.manage')
                        <a href="{{ route('school.settings.edit') }}" class="hover:text-indigo-700">Settings</a>
                    @endcan
                @endisset
                @can('platform.manage')
                    <a href="{{ route('platform.schools.index') }}" class="hover:text-indigo-700">Platform</a>
                @endcan
            </nav>

            <div class="flex items-center gap-4 text-sm">
                @if ($switchableSchools ?? false)
                    <a href="{{ route('schools.select') }}" class="hover:text-indigo-700">Switch school</a>
                @endif
                <span class="text-slate-500">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-600 hover:text-indigo-700">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if ($title)
            <h1 class="mb-6 text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        @endif
        <x-flash />
        {{ $slot }}
    </main>
</body>
</html>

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
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-5 gap-y-2 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-indigo-700">
                @if (isset($currentSchool) && $currentSchool->logo_path)
                    <img src="{{ route('school.logo', ['v' => $currentSchool->updated_at?->timestamp]) }}" alt="" class="h-8 w-8 rounded object-contain">
                @endif
                Nataye LMS
            </a>

            @isset($currentSchool)
                <span class="hidden text-sm text-slate-600 sm:inline">{{ $currentSchool->name }}</span>
            @endisset

            {{-- Small screens: unread count and a menu button; the menu opens below. --}}
            <div class="ml-auto flex items-center gap-3 text-sm lg:hidden">
                @if ($unreadNotifications ?? 0)
                    <a href="{{ route('notifications.index') }}" class="rounded-full bg-indigo-600 px-2 py-0.5 text-xs font-medium text-white" aria-label="{{ __(':count unread notifications', ['count' => $unreadNotifications]) }}">{{ $unreadNotifications }}</a>
                @endif
                <button type="button" aria-controls="main-menu" aria-expanded="false"
                        data-menu-toggle="main-menu"
                        class="rounded-md border border-slate-300 px-3 py-1.5 font-medium">{{ __('Menu') }}</button>
            </div>

            <div id="main-menu" class="hidden w-full flex-col gap-4 border-t border-slate-100 pt-3 lg:flex lg:w-auto lg:flex-1 lg:flex-row lg:items-center lg:gap-5 lg:border-0 lg:pt-0">
            @isset($currentSchool)
                <span class="text-sm text-slate-600 sm:hidden">{{ $currentSchool->name }}</span>
            @endisset
            <nav class="grid grid-cols-2 gap-x-3 gap-y-2 text-sm lg:flex lg:flex-1 lg:flex-wrap lg:items-center lg:gap-y-1">
                @isset($currentSchool)
                    <a href="{{ route('dashboard') }}" class="hover:text-indigo-700">{{ __('Dashboard') }}</a>
                    @if ($currentMembership->hasRole(\App\Domains\Access\SystemRoles::PARENT))
                        <a href="{{ route('family.index') }}" class="hover:text-indigo-700">{{ __('My children') }}</a>
                    @endif
                    @if ($currentMembership->hasRole(\App\Domains\Access\SystemRoles::STUDENT))
                        <a href="{{ route('learn.index') }}" class="hover:text-indigo-700">{{ __('My learning') }}</a>
                        <a href="{{ route('learn.assignments.index') }}" class="hover:text-indigo-700">{{ __('My work') }}</a>
                        <a href="{{ route('learn.results') }}" class="hover:text-indigo-700">{{ __('My results') }}</a>
                        <a href="{{ route('timetable.mine') }}" class="hover:text-indigo-700">{{ __('My timetable') }}</a>
                    @endif
                    @if (Gate::any(\App\Http\Controllers\School\Classroom\ClassController::PERMISSIONS))
                        <a href="{{ route('school.classes.index') }}" class="hover:text-indigo-700">{{ __('Classes') }}</a>
                    @endif
                    @can('attendance.record')
                        <a href="{{ route('timetable.mine') }}" class="hover:text-indigo-700">{{ __('My timetable') }}</a>
                    @endcan
                    @if (Gate::any(['courses.manage', 'courses.manage_all']))
                        <a href="{{ route('school.courses.index') }}" class="hover:text-indigo-700">{{ __('Courses') }}</a>
                    @endif
                    <a href="{{ route('school.videos.index') }}" class="hover:text-indigo-700">{{ __('Videos') }}</a>
                    @if (Gate::any(['attendance.view_all', 'attendance.approve']))
                        <a href="{{ route('school.attendance.index') }}" class="hover:text-indigo-700">{{ __('Attendance') }}</a>
                    @endif
                    @if (Gate::any(['reports.view', 'school.audit.view']))
                        <a href="{{ route('school.reports.index') }}" class="hover:text-indigo-700">{{ __('Reports') }}</a>
                    @endif
                    @can('results.approve')
                        <a href="{{ route('school.results.index') }}" class="hover:text-indigo-700">{{ __('Results') }}</a>
                    @endcan
                    @can('report_cards.manage')
                        <a href="{{ route('school.report-cards.index') }}" class="hover:text-indigo-700">{{ __('Report cards') }}</a>
                    @endcan
                    @can('grading.manage')
                        <a href="{{ route('school.grading.index') }}" class="hover:text-indigo-700">{{ __('Grading') }}</a>
                    @endcan
                    @can('students.view')
                        <a href="{{ route('school.students.index') }}" class="hover:text-indigo-700">{{ __('Students') }}</a>
                    @endcan
                    @can('guardians.manage')
                        <a href="{{ route('school.guardians.index') }}" class="hover:text-indigo-700">{{ __('Guardians') }}</a>
                    @endcan
                    @can('academics.view')
                        <a href="{{ route('school.academics.years.index') }}" class="hover:text-indigo-700">{{ __('Academics') }}</a>
                    @endcan
                    @can('staff.view')
                        <a href="{{ route('school.staff.index') }}" class="hover:text-indigo-700">{{ __('Staff') }}</a>
                    @endcan
                    @if (Gate::any(['students.manage', 'staff.invite']))
                        <a href="{{ route('school.imports.index') }}" class="hover:text-indigo-700">{{ __('Imports') }}</a>
                    @endif
                    <a href="{{ route('school.announcements.index') }}" class="hover:text-indigo-700">{{ __('Announcements') }}</a>
                    <a href="{{ route('school.calendar.index') }}" class="hover:text-indigo-700">{{ __('Calendar') }}</a>
                    @can('school.settings.manage')
                        <a href="{{ route('school.settings.edit') }}" class="hover:text-indigo-700">{{ __('Settings') }}</a>
                    @endcan
                @endisset
                @can('platform.manage')
                    <a href="{{ route('platform.schools.index') }}" class="hover:text-indigo-700">{{ __('Platform') }}</a>
                @endcan
            </nav>

            <div class="flex flex-wrap items-center gap-4 text-sm">
                @if ($showMessages ?? false)
                    <a href="{{ route('messages.index') }}" class="hover:text-indigo-700">
                        {{ __('Messages') }}
                        @if ($unreadMessages ?? 0)
                            <span class="ml-1 rounded-full bg-indigo-600 px-1.5 py-0.5 text-xs font-medium text-white">{{ $unreadMessages }}</span>
                        @endif
                    </a>
                @endif
                @isset($currentSchool)
                    <a href="{{ route('notifications.index') }}" class="hover:text-indigo-700">
                        {{ __('Notifications') }}
                        @if ($unreadNotifications ?? 0)
                            <span class="ml-1 rounded-full bg-indigo-600 px-1.5 py-0.5 text-xs font-medium text-white">{{ $unreadNotifications }}</span>
                        @endif
                    </a>
                @endisset
                @if ($switchableSchools ?? false)
                    <a href="{{ route('schools.select') }}" class="hover:text-indigo-700">{{ __('Switch school') }}</a>
                @endif
                <x-language-switcher />
                <a href="{{ route('account.show') }}" class="text-slate-500 hover:text-indigo-700" title="{{ __('My account') }}">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-600 hover:text-indigo-700">{{ __('Sign out') }}</button>
                </form>
            </div>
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

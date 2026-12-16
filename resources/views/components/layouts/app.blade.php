@props(['title' => null, 'subtitle' => null, 'heading' => true])
@php($dark = request()->cookie('theme') === 'dark')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"@if ($dark) data-theme="dark"@endif>
<head>
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @include('components.layouts.partials.head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:shadow">{{ __('Skip to content') }}</a>

    {{-- Sidebar: always shown on large screens, slides over the page on small ones. --}}
    <div id="main-menu-backdrop" class="fixed inset-0 z-30 hidden bg-slate-950/50 backdrop-blur-sm lg:hidden" data-menu-close="main-menu"></div>
    <aside id="main-menu" class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col border-r border-slate-200 bg-surface shadow-xl lg:flex lg:shadow-none" aria-label="{{ __('Menu') }}">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-5">
            <a href="{{ route('dashboard') }}" aria-label="{{ __('Dashboard') }}"><x-logo /></a>
            <button type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" data-menu-close="main-menu" aria-label="{{ __('Close menu') }}"><x-icon name="x" /></button>
        </div>

        @isset($currentSchool)
            <div class="mx-3 mt-4 flex items-center gap-3 rounded-2xl bg-slate-100 px-3 py-3">
                @if ($currentSchool->logo_path)
                    <img src="{{ route('school.logo', ['v' => $currentSchool->updated_at?->timestamp]) }}" alt="" class="h-10 w-10 shrink-0 rounded-xl bg-surface object-contain p-1">
                @else
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-gradient text-sm font-bold text-white">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($currentSchool->name, 0, 1)) }}</span>
                @endif
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900" title="{{ $currentSchool->name }}">{{ $currentSchool->name }}</p>
                    @if ($switchableSchools ?? false)
                        <a href="{{ route('schools.select') }}" class="text-xs font-medium text-indigo-700 hover:underline">{{ __('Switch school') }}</a>
                    @else
                        <p class="truncate text-xs text-slate-500">{{ auth()->user()->name }}</p>
                    @endif
                </div>
            </div>
        @endisset

        @include('components.layouts.partials.nav')

        <div class="space-y-3 border-t border-slate-200 px-5 py-4">
            <x-language-switcher />
            <button type="button" data-theme-toggle
                    class="flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:border-slate-300">
                <span class="flex items-center gap-2">
                    <x-icon name="moon" class="h-4 w-4 text-indigo-600 dark:hidden" />
                    <x-icon name="sun" class="hidden h-4 w-4 text-indigo-600 dark:block" />
                    <span class="dark:hidden">{{ __('Dark mode') }}</span>
                    <span class="hidden dark:inline">{{ __('Light mode') }}</span>
                </span>
            </button>
            <button type="button" data-install-app hidden
                    class="flex w-full items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:border-indigo-300">
                <x-icon name="device" class="h-4 w-4" />
                <span>{{ __('Install the app on this device') }}</span>
            </button>
        </div>
    </aside>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-surface/85 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" aria-controls="main-menu" aria-expanded="false" data-menu-toggle="main-menu"
                        class="-ml-1 rounded-xl p-2 text-slate-700 hover:bg-slate-100 lg:hidden" aria-label="{{ __('Menu') }}">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>
                <a href="{{ route('dashboard') }}" class="lg:hidden" aria-label="{{ __('Dashboard') }}"><x-logo-mark class="h-8 w-8" /></a>

                @if ($canSearch ?? false)
                    <form method="GET" action="{{ route('search') }}" role="search" class="relative ml-2 hidden w-full max-w-sm md:block">
                        <label for="quick-search" class="sr-only">{{ __('Search') }}</label>
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input id="quick-search" type="search" name="q" maxlength="100" autocomplete="off" data-search-input
                               value="{{ request()->routeIs('search') ? request('q') : '' }}"
                               placeholder="{{ __('Search students, guardians, staff…') }}"
                               class="input h-10 py-0 pl-9 pr-10 text-sm">
                        <kbd class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 rounded-md border border-slate-200 px-1.5 text-[11px] font-semibold text-slate-400">/</kbd>
                    </form>
                @endif

                <div class="ml-auto flex items-center gap-1 sm:gap-2">
                    @if ($canSearch ?? false)
                        <a href="{{ route('search') }}" title="{{ __('Search') }}" data-search-link
                           class="rounded-xl p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 md:hidden {{ request()->routeIs('search') ? 'bg-slate-100 text-slate-900' : '' }}">
                            <x-icon name="search" class="h-6 w-6" />
                            <span class="sr-only">{{ __('Search') }}</span>
                        </a>
                    @endif
                    @if ($showMessages ?? false)
                        <a href="{{ route('messages.index') }}" title="{{ __('Messages') }}"
                           class="relative rounded-xl p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 {{ request()->routeIs('messages.*') ? 'bg-slate-100 text-slate-900' : '' }}">
                            <x-icon name="chat" class="h-6 w-6" />
                            <span class="sr-only">{{ __('Messages') }}</span>
                            @if ($unreadMessages ?? 0)
                                <span class="absolute -right-0.5 -top-0.5 grid min-w-5 place-items-center rounded-full bg-brand-gradient px-1 text-[11px] font-bold leading-5 text-white">{{ $unreadMessages }}</span>
                            @endif
                        </a>
                    @endif
                    @isset($currentSchool)
                        <a href="{{ route('notifications.index') }}" title="{{ __('Notifications') }}"
                           @if ($unreadNotifications ?? 0) aria-label="{{ __(':count unread notifications', ['count' => $unreadNotifications]) }}" @endif
                           class="relative rounded-xl p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 {{ request()->routeIs('notifications.*') ? 'bg-slate-100 text-slate-900' : '' }}">
                            <x-icon name="bell" class="h-6 w-6" />
                            <span class="sr-only">{{ __('Notifications') }}</span>
                            @if ($unreadNotifications ?? 0)
                                <span class="absolute -right-0.5 -top-0.5 grid min-w-5 place-items-center rounded-full bg-brand-gradient px-1 text-[11px] font-bold leading-5 text-white">{{ $unreadNotifications }}</span>
                            @endif
                        </a>
                    @endisset

                    <span class="mx-1 hidden h-6 w-px bg-slate-200 sm:block"></span>

                    <a href="{{ route('account.show') }}" title="{{ __('My account') }}"
                       class="flex items-center gap-2 rounded-xl py-1 pl-1 pr-2 hover:bg-slate-100 {{ request()->routeIs('account.*') ? 'bg-slate-100' : '' }}">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">{{ collect(explode(' ', auth()->user()->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
                        <span class="hidden max-w-40 truncate text-sm font-medium text-slate-700 sm:inline">{{ auth()->user()->name }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-1.5 rounded-xl p-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900" title="{{ __('Sign out') }}">
                            <x-icon name="logout" class="h-5 w-5" />
                            <span class="hidden md:inline">{{ __('Sign out') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main id="content" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            @if ($title && $heading)
                <div class="mb-6">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[1.7rem]">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif
            <x-flash />
            {{ $slot }}
        </main>

        <footer class="mx-auto max-w-6xl px-4 pb-8 pt-2 text-xs text-slate-400 sm:px-6 lg:px-8">
            © {{ now()->year }} Nataye Technology · {{ __('Learning platform') }}
        </footer>
    </div>
</body>
</html>

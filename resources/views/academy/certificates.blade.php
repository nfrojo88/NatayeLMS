<x-layouts.app :title="__('Certificates')" :subtitle="$forChildren ? __('Certificates your children earned by finishing Nataye Academy courses.') : __('Finish every lesson of a course to earn its certificate.')">
    @if ($certificates->isEmpty())
        <x-empty-state icon="trophy" :title="__('No certificates yet')">
            {{ __('Finish every lesson of a Nataye Academy course and its certificate appears here.') }}
            <div class="mt-4"><a href="{{ route('academy.index') }}" class="btn btn-primary btn-sm">{{ __('Nataye Academy') }}</a></div>
        </x-empty-state>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($certificates as $certificate)
                <article class="card p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">🏅 {{ __('Certificate') }}</p>
                    <h2 class="mt-2 font-semibold text-slate-900">{{ $certificate->course_title }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $certificate->student_name }} · {{ $certificate->issued_at->translatedFormat('M j, Y') }}</p>
                    <p class="mt-1 font-mono text-xs text-slate-500">{{ $certificate->code }}</p>
                    <a href="{{ route('academy.certificates.show', $certificate) }}" class="btn btn-secondary btn-sm mt-4">{{ __('Open and print') }}</a>
                </article>
            @endforeach
        </div>
    @endif
</x-layouts.app>

@php use App\Domains\Admissions\ApplicationStatus; @endphp
<x-layouts.app :title="__('Applications')" :subtitle="__('Families apply online; book interviews, decide and admit in one place.')">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="{{ __('Filter') }}">
                <a href="{{ route('school.applications.index', array_filter(['grade' => $gradeId])) }}" class="rounded-full px-3 py-1 {{ $status === null ? 'bg-indigo-600 text-white' : 'border border-slate-300 bg-surface hover:bg-slate-50' }}">{{ __('Open') }}</a>
                @foreach (ApplicationStatus::cases() as $case)
                    <a href="{{ route('school.applications.index', array_filter(['status' => $case->value, 'grade' => $gradeId])) }}" class="rounded-full px-3 py-1 {{ $status === $case ? 'bg-indigo-600 text-white' : 'border border-slate-300 bg-surface hover:bg-slate-50' }}">{{ $case->label() }} · {{ $counts[$case->value] ?? 0 }}</a>
                @endforeach
            </nav>
            <form method="GET" class="mb-4 flex items-end gap-2 text-sm">
                @if ($status) <input type="hidden" name="status" value="{{ $status->value }}"> @endif
                <x-select :label="__('Grade')" name="grade" :placeholder="__('Every grade')">
                    @foreach ($grades as $grade)
                        <option value="{{ $grade->id }}" @selected($gradeId === $grade->id)>{{ $grade->name }}</option>
                    @endforeach
                </x-select>
                <x-button variant="secondary" size="sm">{{ __('Show') }}</x-button>
            </form>

            <div class="space-y-3">
                @forelse ($applications as $application)
                    <a href="{{ route('school.applications.show', $application) }}" class="card block p-4 text-sm hover:border-indigo-300">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900">{{ $application->childName() }}</span>
                            <x-badge :color="$application->status->color()">{{ $application->status->label() }}</x-badge>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ collect([
                            $application->grade->name,
                            __('Age :age', ['age' => $application->date_of_birth->age]),
                            $application->guardian_name.' · '.$application->phone,
                            $application->status === ApplicationStatus::Interview && $application->interview_at ? __('Interview :date', ['date' => $school->local($application->interview_at, 'D, M j, H:i')]) : __('Applied :date', ['date' => $school->local($application->created_at, 'M j')]),
                        ])->join(' · ') }}</p>
                    </a>
                @empty
                    <x-empty-state icon="document" :title="__('No applications here')">{{ $open ? __('Share the application link with families. New applications appear here and as notifications.') : __('Open applications to let families apply online.') }}</x-empty-state>
                @endforelse
            </div>
            <div class="mt-4">{{ $applications->links() }}</div>
        </div>

        <x-panel :title="__('Online applications')">
            <form method="POST" action="{{ route('school.applications.settings') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="applications_open" value="1" @checked($open) class="rounded border-slate-300"> {{ __('Families can apply online') }}</label>
                <x-textarea :label="__('Message on the application page')" name="applications_intro" rows="4" maxlength="{{ \App\Http\Controllers\School\ApplicationController::INTRO_MAX }}" :value="$intro" :hint="__('For example the grades with places, the entrance test and the documents to bring.')" />
                <x-button variant="secondary">{{ __('Save') }}</x-button>
            </form>
            <div class="mt-5 border-t border-slate-100 pt-4 text-sm">
                <p class="text-xs text-slate-500">{{ __('Link to share with families') }}</p>
                <a href="{{ route('admissions.apply', $school->slug) }}" class="break-all text-indigo-700 hover:underline">{{ route('admissions.apply', $school->slug) }}</a>
            </div>
        </x-panel>
    </div>
</x-layouts.app>

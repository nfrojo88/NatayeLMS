@php use App\Domains\Admissions\ApplicationStatus; @endphp
<x-layouts.guest :title="__('Your application · :school', ['school' => $school->name])">
    @if (session('submitted'))
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900">
            <p class="font-semibold">{{ __('Thank you. Your application has been sent.') }}</p>
            <p class="mt-2">{{ __('Your reference:') }} <span class="text-lg font-bold tracking-widest">{{ session('submitted') }}</span></p>
            <p class="mt-2">{{ __('Write it down. With your phone number it lets you check the application here.') }}</p>
        </div>
    @endif

    @if ($application)
        <dl class="space-y-3 text-sm">
            <div><dt class="text-xs text-slate-500">{{ __('Child') }}</dt><dd class="font-medium">{{ $application->childName() }} · {{ $application->grade->name }}</dd></div>
            <div><dt class="text-xs text-slate-500">{{ __('Applied on') }}</dt><dd>{{ $school->local($application->created_at, 'M j, Y') }}</dd></div>
            <div><dt class="text-xs text-slate-500">{{ __('Where it stands') }}</dt><dd><x-badge :color="$application->status->color()">{{ $application->status->label() }}</x-badge></dd></div>
            @if ($application->status === ApplicationStatus::Interview && $application->interview_at)
                <div class="rounded-lg bg-amber-50 p-3 text-amber-900">
                    <p class="font-semibold">{{ __('Please come on :date', ['date' => $school->local($application->interview_at, 'l, M j, Y · H:i')]) }}</p>
                    @if ($application->interview_note)<p class="mt-1">{{ $application->interview_note }}</p>@endif
                </div>
            @endif
            @if ($application->status === ApplicationStatus::Accepted)
                <p class="rounded-lg bg-green-50 p-3 text-green-900">{{ __('A place is offered. Please contact the school office to complete the admission.') }}</p>
            @endif
            @if ($application->decision_note && $application->decided_at !== null)
                <div><dt class="text-xs text-slate-500">{{ __('Message from the school') }}</dt><dd class="whitespace-pre-line">{{ $application->decision_note }}</dd></div>
            @endif
        </dl>
        <p class="mt-6 text-sm"><a href="{{ route('admissions.status', $school->slug) }}" class="text-indigo-700 hover:underline">{{ __('Check another application') }}</a></p>
    @else
        @if ($notFound ?? false)
            <p class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ __('No application matches this reference and phone number.') }}</p>
        @endif
        <form method="POST" action="{{ route('admissions.check', $school->slug) }}" class="space-y-4">
            @csrf
            <x-field :label="__('Reference')" name="reference" maxlength="12" required :value="old('reference', session('submitted'))" autocapitalize="characters" />
            <x-field :label="__('Phone you gave')" name="phone" type="tel" maxlength="32" required />
            <x-button class="w-full justify-center">{{ __('Check') }}</x-button>
        </form>
        <p class="mt-5 text-center text-sm"><a href="{{ route('admissions.apply', $school->slug) }}" class="text-indigo-700 hover:underline">{{ __('Apply for a place') }}</a></p>
    @endif
</x-layouts.guest>

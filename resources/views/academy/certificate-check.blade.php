<x-layouts.guest :title="__('Check a certificate')" :subtitle="__('Enter the code printed on a Nataye Academy certificate.')">
    <form method="GET" action="{{ route('certificates.check') }}" class="space-y-4">
        <x-field :label="__('Certificate code')" name="code" :value="$code" placeholder="NC-XXXX-XXXX" required autocomplete="off" />
        <x-button class="w-full justify-center">{{ __('Check') }}</x-button>
    </form>

    @if ($code !== '')
        @if ($certificate)
            <div class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900" role="status">
                <p class="font-semibold">✓ {{ __('This certificate is real.') }}</p>
                <dl class="mt-2 space-y-1">
                    <div><dt class="inline font-medium">{{ __('Student') }}:</dt> <dd class="inline">{{ $certificate->publicName() }}</dd></div>
                    <div><dt class="inline font-medium">{{ __('Course') }}:</dt> <dd class="inline">{{ $certificate->course_title }}</dd></div>
                    <div><dt class="inline font-medium">{{ __('Issued') }}:</dt> <dd class="inline">{{ $certificate->issued_at->setTimezone(\App\Domains\Academy\Academy::TIMEZONE)->translatedFormat('M j, Y') }}</dd></div>
                    <div><dt class="inline font-medium">{{ __('Code') }}:</dt> <dd class="inline font-mono">{{ $certificate->code }}</dd></div>
                </dl>
            </div>
        @else
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-900" role="status">
                {{ __('No certificate has this code. Check the letters and numbers and try again.') }}
            </div>
        @endif
    @endif
</x-layouts.guest>

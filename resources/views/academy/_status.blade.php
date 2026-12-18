{{-- The subscription banner. $subscription (nullable), $hasAccess. --}}
@if ($subscription)
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900">
        <span>
            {{ $subscription->audience === \App\Domains\Academy\Enums\Audience::School
                ? __('Your school subscribes to Nataye Academy until :date.', ['date' => $subscription->ends_on->translatedFormat('M j, Y')])
                : __('Nataye Academy is open until :date.', ['date' => $subscription->ends_on->translatedFormat('M j, Y')]) }}
        </span>
        <a href="{{ route('academy.subscribe') }}" class="font-medium underline">{{ __('Subscription') }}</a>
    </div>
@elseif (! $hasAccess)
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <span>{{ __('Free lessons are open to everyone. Subscribe to open every course, video and practice question.') }}</span>
        <a href="{{ route('academy.subscribe') }}" class="btn btn-primary btn-sm">{{ __('Subscribe') }}</a>
    </div>
@endif

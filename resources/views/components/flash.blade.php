@php
    // Fortify reports what it did with a code; show it as a sentence.
    $status = match (session('status')) {
        'profile-information-updated' => __('Profile saved.'),
        'password-updated' => __('Password changed.'),
        'two-factor-authentication-enabled' => __('Scan the code with your authenticator app, then enter the code it shows.'),
        'two-factor-authentication-confirmed' => __('Two-step sign-in is on.'),
        'two-factor-authentication-disabled' => __('Two-step sign-in is off.'),
        'recovery-codes-generated' => __('New recovery codes were made. The old ones no longer work.'),
        default => session('status'),
    };
@endphp
@if ($status)
    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
        {{ $status }}
    </div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

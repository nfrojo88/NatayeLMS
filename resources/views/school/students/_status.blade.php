@php
    $color = match ($status) {
        \App\Domains\People\Enums\StudentStatus::Active => 'green',
        \App\Domains\People\Enums\StudentStatus::Applicant => 'amber',
        default => 'slate',
    };
@endphp
<x-badge :color="$color">{{ $status->label() }}</x-badge>

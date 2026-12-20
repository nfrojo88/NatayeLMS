{{-- Today's check-in for a staff member. Needs $today (record or null). --}}
@php use App\Domains\StaffAttendance\StaffAttendanceStatus; @endphp
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="text-sm">
        @if ($today === null)
            <p class="text-slate-700">{{ __('You have not checked in today.') }}</p>
        @else
            <p><x-badge :color="$today->status->color()">{{ $today->status->label() }}</x-badge>
                @if ($today->arrived_at) <span class="ml-1 text-slate-700">{{ __('Arrived :time', ['time' => $today->arrived_at]) }}</span>@endif
                @if ($today->left_at) <span class="text-slate-700"> · {{ __('left :time', ['time' => $today->left_at]) }}</span>@endif
            </p>
        @endif
        @error('check_in') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    </div>
    @if ($today === null)
        <form method="POST" action="{{ route('school.staff-attendance.check-in') }}">@csrf<x-button size="sm">{{ __('Check in') }}</x-button></form>
    @elseif (in_array($today->status, [StaffAttendanceStatus::Present, StaffAttendanceStatus::Late], true) && $today->left_at === null)
        <form method="POST" action="{{ route('school.staff-attendance.check-out') }}">@csrf<x-button size="sm" variant="secondary">{{ __('Check out') }}</x-button></form>
    @endif
</div>

<x-layouts.app :title="__('Invite staff')">
    <form method="POST" action="{{ route('school.staff.store') }}" class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        <x-field :label="__('Full name')" name="name" required />
        <x-field :label="__('Email')" name="email" type="email" required />
        @include('school.staff._roles')
        <x-button>{{ __('Send invitation') }}</x-button>
    </form>
</x-layouts.app>

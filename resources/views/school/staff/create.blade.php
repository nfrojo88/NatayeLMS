<x-layouts.app title="Invite staff">
    <form method="POST" action="{{ route('school.staff.store') }}" class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        <x-field label="Full name" name="name" required />
        <x-field label="Email" name="email" type="email" required />
        @include('school.staff._roles')
        <x-button>Send invitation</x-button>
    </form>
</x-layouts.app>

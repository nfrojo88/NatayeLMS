<x-layouts.guest title="No school access">
    <p class="text-sm text-slate-600">
        Your account isn't linked to an active school yet, or your access has been suspended.
        Please contact your school administrator.
    </p>
    <form method="POST" action="{{ route('logout') }}" class="mt-6">
        @csrf
        <x-button>Sign out</x-button>
    </form>
</x-layouts.guest>

<x-layouts.guest :title="__('No school access')">
    <p class="text-sm text-slate-600">
        {{ __('Your account is not linked to an active school yet, or your access has been suspended. Please contact your school administrator.') }}
    </p>
    <form method="POST" action="{{ route('logout') }}" class="mt-6">
        @csrf
        <x-button>{{ __('Sign out') }}</x-button>
    </form>
</x-layouts.guest>

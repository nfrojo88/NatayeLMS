<x-layouts.app title="Academics">
    @include('school.academics._nav')

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if ($years->isEmpty())
                <x-empty-state title="No academic years yet">Create the first academic year to start adding terms and sections.</x-empty-state>
            @else
                <x-table :headers="['Year', 'Dates', 'Terms', 'Sections', 'Status']">
                    @foreach ($years as $year)
                        <tr>
                            <td class="px-4 py-2">
                                <a href="{{ route('school.academics.years.show', $year) }}" class="text-indigo-700 hover:underline">{{ $year->name }}</a>
                                @if ($year->is_current) <x-badge color="green">Current</x-badge> @endif
                            </td>
                            <td class="px-4 py-2">{{ $year->start_date->format('M j, Y') }} – {{ $year->end_date->format('M j, Y') }}</td>
                            <td class="px-4 py-2">{{ $year->terms_count }}</td>
                            <td class="px-4 py-2">{{ $year->sections_count }}</td>
                            <td class="px-4 py-2">{{ $year->status->label() }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </div>

        @can('academics.manage')
            <x-panel title="New academic year">
                <form method="POST" action="{{ route('school.academics.years.store') }}" class="space-y-4">
                    @csrf
                    <x-field label="Name" name="name" required placeholder="2026/27" />
                    <x-field label="Starts" name="start_date" type="date" required />
                    <x-field label="Ends" name="end_date" type="date" required />
                    <x-button>Create year</x-button>
                </form>
            </x-panel>
        @endcan
    </div>
</x-layouts.app>

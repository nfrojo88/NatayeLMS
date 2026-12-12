<x-layouts.app :title="__('Academics')">
    @include('school.academics._nav')

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if ($subjects->isEmpty())
                <x-empty-state :title="__('No subjects yet')">{{ __('Add the subjects your school teaches.') }}</x-empty-state>
            @else
                <x-table :headers="[__('Code'), __('Name'), __('Status'), '']">
                    @foreach ($subjects as $subject)
                        <tr>
                            <td class="px-4 py-2 font-medium tabular-nums tracking-tight text-xs">{{ $subject->code }}</td>
                            <td class="px-4 py-2">{{ $subject->name }}</td>
                            <td class="px-4 py-2"><x-badge :color="$subject->status === 'active' ? 'green' : 'slate'">{{ __(ucfirst($subject->status)) }}</x-badge></td>
                            <td class="px-4 py-2 text-right">
                                @can('academics.manage')
                                    <form method="POST" action="{{ route('school.academics.subjects.update', $subject) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $subject->name }}">
                                        <input type="hidden" name="status" value="{{ $subject->status === 'active' ? 'inactive' : 'active' }}">
                                        <button class="text-xs text-indigo-700 hover:underline">{{ $subject->status === 'active' ? __('Deactivate') : __('Activate') }}</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </div>
        @can('academics.manage')
            <x-panel :title="__('Add subject')">
                <form method="POST" action="{{ route('school.academics.subjects.store') }}" class="space-y-4">
                    @csrf
                    <x-field :label="__('Name')" name="name" required :placeholder="__('Mathematics')" />
                    <x-field :label="__('Code')" name="code" required :placeholder="__('MATH')" />
                    <x-field :label="__('Description')" name="description" />
                    <x-button>{{ __('Add subject') }}</x-button>
                </form>
            </x-panel>
        @endcan
    </div>
</x-layouts.app>

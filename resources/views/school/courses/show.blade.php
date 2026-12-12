<x-layouts.app :title="$course->title">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('school.courses.index') }}" class="text-indigo-700 hover:underline">← {{ __('Courses') }}</a>
        <span>{{ $course->subject?->name }} · {{ $course->grade?->name }}</span>
        <span>{{ __('Taught to:') }} {{ $course->sections->map(fn ($s) => $s->offering?->section->label())->filter()->join(', ') ?: __('no class yet') }}</span>
        <x-badge :color="$course->status->color()">{{ $course->status->label() }}</x-badge>
    </div>

    @unless ($course->isPublished())
        <p class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ __('Students cannot see this course until it is published. Students see published modules and the published lessons in them.') }}
        </p>
    @endunless

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @forelse ($course->modules as $module)
                <x-panel>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-semibold">{{ $module->sequence }}. {{ $module->title }}</h2>
                        <x-badge :color="$module->is_published ? 'green' : 'slate'">{{ $module->is_published ? __('Published') : __('Draft') }}</x-badge>
                    </div>
                    @if ($module->description)
                        <p class="mb-3 text-sm text-slate-600">{{ $module->description }}</p>
                    @endif

                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($module->lessons as $lesson)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <a href="{{ route('school.lessons.edit', $lesson) }}" class="text-indigo-700 hover:underline">{{ $lesson->sequence }}. {{ $lesson->title }}</a>
                                <span class="flex items-center gap-3 text-slate-500">
                                    {{ $lesson->content_type->label() }}
                                    @if ($lesson->resources_count) · {{ $lesson->resources_count }} {{ Str::plural('file', $lesson->resources_count) }} @endif
                                    <x-badge :color="$lesson->is_published ? 'green' : 'slate'">{{ $lesson->is_published ? __('Published') : __('Draft') }}</x-badge>
                                </span>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">{{ __('No lessons yet.') }}</li>
                        @endforelse
                    </ul>

                    <div class="mt-4 flex flex-wrap items-center gap-4 text-sm">
                        <a href="{{ route('school.lessons.create', $module) }}" class="text-indigo-700 hover:underline">{{ __('Add lesson') }}</a>
                        <details>
                            <summary class="cursor-pointer text-indigo-700">{{ __('Edit module') }}</summary>
                            <form method="POST" action="{{ route('school.modules.update', $module) }}" class="mt-3 space-y-3">
                                @csrf @method('PUT')
                                <x-field :label="__('Title')" name="title" :value="$module->title" required />
                                <x-textarea :label="__('Description')" name="description" :value="$module->description" rows="2" />
                                <x-field :label="__('Order')" name="sequence" type="number" min="1" :value="$module->sequence" required />
                                <label class="flex items-center gap-2"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked($module->is_published)> {{ __('Published') }}</label>
                                <x-button>{{ __('Save module') }}</x-button>
                            </form>
                        </details>
                        @if ($module->lessons->isEmpty())
                            <form method="POST" action="{{ route('school.modules.destroy', $module) }}" onsubmit="return confirm(@js(__('Remove this module?')))">
                                @csrf @method('DELETE')
                                <button class="text-red-700 hover:underline">{{ __('Remove') }}</button>
                            </form>
                        @endif
                    </div>
                </x-panel>
            @empty
                <x-empty-state :title="__('No modules yet')">{{ __('Add a module (for example a unit or chapter), then add lessons to it.') }}</x-empty-state>
            @endforelse
        </div>

        <div class="space-y-6">
            <x-panel :title="__('Add module')">
                <form method="POST" action="{{ route('school.courses.modules.store', $course) }}" class="space-y-4">
                    @csrf
                    <x-field :label="__('Title')" name="title" required />
                    <x-textarea :label="__('Description')" name="description" rows="2" />
                    <x-button>{{ __('Add module') }}</x-button>
                </form>
            </x-panel>

            <x-panel :title="__('Course details')">
                <form method="POST" action="{{ route('school.courses.update', $course) }}" class="space-y-4">
                    @csrf @method('PUT')
                    <x-field :label="__('Title')" name="title" :value="$course->title" required />
                    <x-textarea :label="__('Description')" name="description" :value="$course->description" rows="3" />
                    <x-select :label="__('Status')" name="status" required>
                        @foreach (\App\Domains\Learning\Enums\CourseStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($course->status === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </x-select>
                    <x-button>{{ __('Save course') }}</x-button>
                </form>
            </x-panel>
        </div>
    </div>
</x-layouts.app>

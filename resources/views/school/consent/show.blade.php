<x-layouts.app :title="$consent->title" :subtitle="$consent->event_date->translatedFormat('l, M j, Y').' · '.$consent->sections->map->label()->join(', ')">
    <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
        <a href="{{ route('school.consent.index') }}" class="text-indigo-700 hover:underline">← {{ __('Permission slips') }}</a>
        <span>{{ __('Reply by :date', ['date' => $consent->respond_by->translatedFormat('D, M j')]) }}</span>
        @if ($consent->createdBy?->user)<span>{{ __('Sent by :name', ['name' => $consent->createdBy->user->name]) }}</span>@endif
        @if ($consent->isOpen($today))
            <x-badge color="indigo">{{ __('Open') }}</x-badge>
        @else
            <x-badge>{{ __('Closed') }}</x-badge>
        @endif
    </div>
    @error('remind') <p class="mb-4 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700">{{ $message }}</p> @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-1">
            <x-panel :title="__('Details for families')">
                <p class="whitespace-pre-line text-sm text-slate-700">{{ $consent->details }}</p>
            </x-panel>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('school.consent.print', $consent) }}" class="btn btn-secondary btn-sm">{{ __('Print the list') }}</a>
                @if ($consent->isOpen($today) && $waiting > 0)
                    <form method="POST" action="{{ route('school.consent.remind', $consent) }}">
                        @csrf
                        <button class="btn btn-secondary btn-sm">{{ trans_choice('{1} Remind :count family|[2,*] Remind :count families', $waiting) }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('school.consent.close', $consent) }}" @unless ($consent->closed) data-confirm="{{ __('Close this permission slip? Families will no longer be able to answer.') }}" @endunless>
                    @csrf
                    <button class="btn btn-secondary btn-sm">{{ $consent->closed ? __('Open again') : __('Close') }}</button>
                </form>
            </div>
            @if ($consent->reminded_at)
                <p class="text-xs text-slate-500">{{ __('Last reminder: :date', ['date' => $currentSchool->local($consent->reminded_at, 'M j, H:i')]) }}</p>
            @endif
        </div>

        <x-panel :title="__('Answers')" class="lg:col-span-2">
            @if ($students->isEmpty())
                <p class="text-sm text-slate-500">{{ __('No students are enrolled in these classes.') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-slate-600">
                            <tr>
                                <th class="px-4 py-2">{{ __('Student') }}</th>
                                <th class="px-4 py-2">{{ __('Answer') }}</th>
                                <th class="px-4 py-2">{{ __('From the family') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($students as $student)
                                @php($r = $responses->get($student->id))
                                <tr>
                                    <td class="px-4 py-2">
                                        <span class="font-medium">{{ $student->fullName() }}</span>
                                        @if ($health->has($student->id))
                                            <a href="{{ route('school.students.health', $student) }}" class="ml-1 inline-flex" title="{{ __('Allergy or medical condition: open the health information') }}"><x-badge color="red">{{ __('Health') }}</x-badge></a>
                                        @endif
                                        <span class="block text-xs text-slate-500">{{ $student->activeEnrollment?->section->label() }}</span>
                                    </td>
                                    <td class="px-4 py-2">
                                        @if ($r === null)
                                            <x-badge color="amber">{{ __('Waiting') }}</x-badge>
                                        @elseif ($r->agreed)
                                            <x-badge color="green">{{ __('Yes') }}</x-badge>
                                        @else
                                            <x-badge color="red">{{ __('No') }}</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-xs text-slate-600">
                                        @if ($r)
                                            {{ collect([$r->respondedBy?->name, $currentSchool->local($r->updated_at, 'M j, H:i')])->filter()->join(' · ') }}
                                            @if ($r->note)<span class="mt-0.5 block whitespace-pre-line text-slate-800">“{{ $r->note }}”</span>@endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>
    </div>
</x-layouts.app>

<x-layouts.app :title="$own ? __('My progress') : __('Progress of :name', ['name' => $student->name])" :subtitle="__('Nataye Academy lessons finished and exam practice scores.')">
    @if ($children->count() > 1 || (! $own && $children->isNotEmpty()))
        <nav class="mb-6 flex flex-wrap gap-2" aria-label="{{ __('Children') }}">
            @foreach ($children as $child)
                <a href="{{ route('academy.progress', ['child' => $child->id]) }}" @class(['btn btn-sm', 'btn-primary' => $child->id === $student->id, 'btn-secondary' => $child->id !== $student->id])>{{ $child->name }}</a>
            @endforeach
        </nav>
    @endif

    <p class="mb-4 text-sm"><a href="{{ route('academy.certificates.index') }}" class="font-medium text-indigo-700 hover:underline">🏅 {{ __('Certificates') }} →</a></p>

    @if ($subscription)
        <p class="mb-4 text-sm text-green-800">{{ __('Nataye Academy is open until :date.', ['date' => $subscription->ends_on->translatedFormat('M j, Y')]) }}</p>
    @endif

    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @include('academy._stat', ['label' => __('Lessons finished'), 'value' => $lessons])
        @include('academy._stat', ['label' => __('Practice sets done'), 'value' => $finished])
        @include('academy._stat', ['label' => __('Last active'), 'value' => $lastActive ? \Illuminate\Support\Carbon::parse($lastActive)->diffForHumans() : '—'])
        @if ($own)
            <a href="{{ route('academy.mistakes') }}" class="card block p-4 hover:border-indigo-300">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('My mistakes') }}</p>
                <p @class(['mt-1 text-2xl font-bold', 'text-red-700' => $mistakes > 0, 'text-slate-900' => $mistakes === 0])>{{ $mistakes }}</p>
                <p class="mt-0.5 text-xs text-indigo-700">{{ $mistakes > 0 ? __('Try them again') : __('Nothing to review') }} →</p>
            </a>
        @endif
    </div>

    @if ($finished === 0 && $courses->isEmpty())
        <x-empty-state icon="trophy" :title="$own ? __('Nothing here yet') : __(':name has not started yet', ['name' => $student->name])">
            {{ __('Watch a lesson or try a practice set and progress will show here.') }}
            @if ($own)
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('academy.index') }}" class="btn btn-secondary btn-sm">{{ __('Nataye Academy') }}</a>
                    <a href="{{ route('academy.practice.index') }}" class="btn btn-primary btn-sm">{{ __('Exam practice') }}</a>
                </div>
            @endif
        </x-empty-state>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            <x-panel :title="__('Practice by subject')" :description="__('Average of the best score in each set tried.')">
                @forelse ($subjects as $row)
                    <div class="border-b border-slate-100 py-2.5 last:border-0">
                        <div class="flex items-center justify-between gap-2 text-sm">
                            <span><span class="font-medium text-slate-900">{{ $row['subject'] }}</span> <span class="text-slate-500">· {{ $row['level']->shortLabel() }}</span></span>
                            <span @class(['font-semibold', 'text-green-700' => $row['average'] >= $weakBelow, 'text-red-700' => $row['average'] < $weakBelow])>{{ $row['average'] }}%</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100" role="presentation">
                            <div @class(['h-2 rounded-full', 'bg-green-500' => $row['average'] >= $weakBelow, 'bg-red-400' => $row['average'] < $weakBelow]) style="width: {{ max(2, $row['average']) }}%"></div>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ trans_choice('{1} :count set|[2,*] :count sets', $row['sets']) }} · {{ trans_choice('{1} :count attempt|[2,*] :count attempts', $row['attempts']) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No practice yet.') }}</p>
                @endforelse
            </x-panel>

            <x-panel :title="__('Work on these')" :description="__('Sets where the best score is under :percent%.', ['percent' => $weakBelow])">
                @forelse ($weak as $row)
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2.5 text-sm last:border-0">
                        <span>
                            @if ($own && $row['set']->is_published)
                                <a href="{{ route('academy.practice.show', $row['set']) }}" class="font-medium text-indigo-700 hover:underline">{{ $row['set']->title }}</a>
                            @else
                                <span class="font-medium text-slate-900">{{ $row['set']->title }}</span>
                            @endif
                            <span class="block text-xs text-slate-500">{{ $row['set']->subject }} · {{ $row['set']->kind->label() }}</span>
                        </span>
                        <x-badge color="red">{{ $row['best'] }}%</x-badge>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ $finished > 0 ? __('Every set tried is at :percent% or more. Well done!', ['percent' => $weakBelow]) : __('No practice yet.') }}</p>
                @endforelse
            </x-panel>

            <x-panel :title="__('Courses')">
                @forelse ($courses as $row)
                    <div class="border-b border-slate-100 py-2.5 last:border-0">
                        <div class="flex items-center justify-between gap-2 text-sm">
                            @if ($own)
                                <a href="{{ route('academy.courses.show', $row['course']) }}" class="font-medium text-indigo-700 hover:underline">{{ $row['course']->title }}</a>
                            @else
                                <span class="font-medium text-slate-900">{{ $row['course']->title }}</span>
                            @endif
                            <span class="text-xs text-slate-500">{{ __(':done of :total lessons', ['done' => $row['done'], 'total' => $row['total']]) }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100" role="presentation"><div class="h-2 rounded-full bg-indigo-500" style="width: {{ max(2, $row['percent']) }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No lessons finished yet.') }}</p>
                @endforelse
            </x-panel>

            <x-panel :title="__('Recent practice')">
                @forelse ($recent as $attempt)
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2.5 text-sm last:border-0">
                        <span>
                            @if ($own)
                                <a href="{{ route('academy.attempts.result', $attempt) }}" class="font-medium text-indigo-700 hover:underline">{{ $attempt->set->title }}</a>
                            @else
                                <span class="font-medium text-slate-900">{{ $attempt->set->title }}</span>
                            @endif
                            <span class="block text-xs text-slate-500">{{ $attempt->submitted_at->translatedFormat('M j, Y') }} · {{ $attempt->set->kind->label() }}</span>
                        </span>
                        <span class="text-right">
                            <span @class(['font-semibold', 'text-green-700' => $attempt->percent() >= $weakBelow, 'text-red-700' => $attempt->percent() < $weakBelow])>{{ $attempt->percent() }}%</span>
                            <span class="block text-xs text-slate-500">{{ $attempt->score }}/{{ $attempt->total }}</span>
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No practice yet.') }}</p>
                @endforelse
            </x-panel>
        </div>
    @endif
</x-layouts.app>

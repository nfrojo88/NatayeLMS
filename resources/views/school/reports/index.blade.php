<x-layouts.app :title="__('Reports')">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($reports as $key => [$title, $description])
            <a href="{{ route('school.reports.show', $key) }}" class="block rounded-xl border border-slate-200 bg-white p-5 hover:border-indigo-300">
                <p class="font-semibold text-indigo-700">{{ $title }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $description }}</p>
            </a>
        @endforeach
    </div>
</x-layouts.app>

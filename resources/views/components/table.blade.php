@props(['headers' => []])
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-[var(--radius-card)] border border-slate-200 bg-surface shadow-[var(--shadow-card)]']) }}>
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
            <tr>
                @foreach ($headers as $header)
                    <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 [&>tr]:transition-colors [&>tr:hover]:bg-slate-50/70">
            {{ $slot }}
        </tbody>
    </table>
</div>

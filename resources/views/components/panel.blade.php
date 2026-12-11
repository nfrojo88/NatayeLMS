@props(['title' => null])
<section {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-6']) }}>
    @if ($title)
        <h2 class="mb-4 font-semibold">{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>

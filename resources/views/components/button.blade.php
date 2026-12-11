@props(['variant' => 'primary'])
@php
    $colors = $variant === 'danger'
        ? 'bg-red-600 hover:bg-red-700 focus:ring-red-500'
        : 'bg-indigo-600 hover:bg-indigo-700 focus:ring-indigo-500';
@endphp
<button {{ $attributes->merge(['type' => 'submit', 'class' => "rounded-md px-4 py-2 text-sm font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 {$colors}"]) }}>
    {{ $slot }}
</button>

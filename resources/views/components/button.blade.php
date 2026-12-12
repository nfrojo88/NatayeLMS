@props(['variant' => 'primary', 'size' => null, 'href' => null])
@php
    $classes = 'btn btn-'.(in_array($variant, ['primary', 'secondary', 'danger', 'success'], true) ? $variant : 'primary').($size === 'sm' ? ' btn-sm' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif

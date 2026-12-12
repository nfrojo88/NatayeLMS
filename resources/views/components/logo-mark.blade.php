@props(['tone' => 'gradient'])
{{-- The Nataye circuit-board "N" (brand guidelines). tone: gradient | white. --}}
@php($id = 'nm'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)))
<svg viewBox="140 120 720 760" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'h-9 w-9']) }}>
    <defs>
        <linearGradient id="{{ $id }}g" gradientUnits="userSpaceOnUse" x1="250" y1="120" x2="760" y2="880">
            <stop offset="0" stop-color="#00C6FF"/><stop offset="1" stop-color="#0B3FB0"/>
        </linearGradient>
        <mask id="{{ $id }}m" maskUnits="userSpaceOnUse" x="0" y="0" width="1000" height="1000">
            <rect width="1000" height="1000" fill="#000"/>
            <path d="M330 600 L330 313.79 A30 30 0 0 1 386.1 299 L613.9 701 A30 30 0 0 0 670 686.21 L670 400" fill="none" stroke="#fff" stroke-width="150" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M330 600 L330 313.79 A30 30 0 0 1 386.1 299 L613.9 701 A30 30 0 0 0 670 686.21 L670 400" fill="none" stroke="#000" stroke-width="84" stroke-linecap="round" stroke-linejoin="round"/>
            <g stroke="#fff" stroke-width="33" stroke-linecap="round"><path d="M330 675 L330 800"/><path d="M670 325 L670 200"/><path d="M538.1 419 L538.1 290"/><path d="M461.9 581 L461.9 710"/></g>
            <g fill="#fff"><circle cx="330" cy="840" r="49"/><circle cx="670" cy="160" r="49"/><circle cx="538.1" cy="255" r="49"/><circle cx="461.9" cy="745" r="49"/></g>
            <g fill="#000"><circle cx="330" cy="840" r="21"/><circle cx="670" cy="160" r="21"/><circle cx="538.1" cy="255" r="21"/><circle cx="461.9" cy="745" r="21"/></g>
        </mask>
    </defs>
    <rect width="1000" height="1000" fill="{{ $tone === 'white' ? '#fff' : 'url(#'.$id.'g)' }}" mask="url(#{{ $id }}m)"/>
</svg>

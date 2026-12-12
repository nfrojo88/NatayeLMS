@props(['label', 'name', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null])
<label class="block">
    <span class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}@if ($required) <span class="text-red-600" aria-hidden="true">*</span>@endif</span>
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
        @required($required) @error($name) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'input']) }}>
    @if ($hint)
        <span class="mt-1 block text-xs text-slate-500">{{ $hint }}</span>
    @endif
    @error($name)
        <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>
    @enderror
</label>

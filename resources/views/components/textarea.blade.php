@props(['label', 'name', 'value' => null, 'required' => false, 'rows' => 4, 'hint' => null])
<label class="block">
    <span class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}@if ($required) <span class="text-red-600" aria-hidden="true">*</span>@endif</span>
    <textarea name="{{ $name }}" rows="{{ $rows }}" @required($required) @error($name) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'input']) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)
        <span class="mt-1 block text-xs text-slate-500">{{ $hint }}</span>
    @endif
    @error($name)
        <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>
    @enderror
</label>

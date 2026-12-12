@props(['label', 'name', 'required' => false, 'placeholder' => null])
<label class="block">
    <span class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}@if ($required) <span class="text-red-600" aria-hidden="true">*</span>@endif</span>
    <select name="{{ $name }}" @required($required) @error($name) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'input pr-8']) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        {{ $slot }}
    </select>
    @error($name)
        <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>
    @enderror
</label>

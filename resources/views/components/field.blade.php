@props(['label', 'name', 'type' => 'text', 'value' => null, 'required' => false])
<label class="block">
    <span class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}@if ($required) <span class="text-red-600">*</span>@endif</span>
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
        @required($required)
        {{ $attributes->merge(['class' => 'block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500']) }}>
    @error($name)
        <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
    @enderror
</label>

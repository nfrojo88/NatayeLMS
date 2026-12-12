<fieldset class="space-y-2">
    <legend class="mb-1 text-sm font-medium text-slate-700">{{ __('Roles') }} <span class="text-red-600">*</span></legend>
    @foreach ($roles as $role)
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="roles[]" value="{{ $role->code }}" @checked(in_array($role->code, old('roles', $selected ?? []), true)) class="mt-0.5 rounded border-slate-300">
            <span><span class="font-medium">{{ $role->name }}</span> <span class="block text-xs text-slate-500">{{ $role->description }}</span></span>
        </label>
    @endforeach
</fieldset>

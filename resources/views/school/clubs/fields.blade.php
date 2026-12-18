<x-field :label="__('Name')" name="name" :value="$club?->name" required maxlength="100" :hint="__('For example: Chess club, Football, Science club.')" />
<x-textarea :label="__('About the club (optional)')" name="description" rows="3" :value="$club?->description" maxlength="1000" />
<x-field :label="__('When and where it meets (optional)')" name="meets" :value="$club?->meets" maxlength="150" :hint="__('For example: Wednesdays 15:30, Room 4.')" />
<x-select :label="__('Leader')" name="leader_membership_id" :placeholder="__('No leader yet')">
    @foreach ($teachers as $teacher)
        <option value="{{ $teacher->id }}" @selected((int) old('leader_membership_id', $club?->leader_membership_id) === $teacher->id)>{{ $teacher->user->name }}</option>
    @endforeach
</x-select>
<x-field :label="__('Places (optional)')" name="capacity" type="number" :value="$club?->capacity" min="1" max="500" :hint="__('Leave empty for no limit.')" />
<label class="flex items-start gap-2 text-sm">
    <input type="hidden" name="open_to_join" value="0">
    <input type="checkbox" name="open_to_join" value="1" class="mt-0.5" @checked(old('open_to_join', $club?->open_to_join ?? true))>
    <span>{{ __('Students may join on their own') }}<span class="block text-xs text-slate-500">{{ __('Otherwise only the leader adds members.') }}</span></span>
</label>

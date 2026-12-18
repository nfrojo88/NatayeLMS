<x-field :label="__('Name')" name="name" :value="old('name', $room?->name)" required maxlength="50" :hint="__('Use the same name as in the timetable, so lessons held there count as bookings.')" />
<x-field :label="__('Seats (optional)')" name="capacity" type="number" min="1" :value="old('capacity', $room?->capacity)" />
<x-field :label="__('Description (optional)')" name="description" :value="old('description', $room?->description)" maxlength="200" :hint="__('For example: projector, 20 computers, ground floor.')" />

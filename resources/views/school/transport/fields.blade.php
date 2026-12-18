<x-field :label="__('Route name')" name="name" :value="$route?->name" required maxlength="100" :hint="__('For example: Route 1 · Bole – CMC.')" />
<div class="space-y-4">
    <x-field :label="__('Vehicle (optional)')" name="vehicle" :value="$route?->vehicle" maxlength="50" :hint="__('Plate number or bus name.')" />
    <x-field :label="__('Seats (optional)')" name="seats" type="number" :value="$route?->seats" min="1" max="120" />
</div>
<div class="space-y-4">
    <x-field :label="__('Driver (optional)')" name="driver_name" :value="$route?->driver_name" maxlength="120" />
    <x-field :label="__('Driver\'s phone (optional)')" name="driver_phone" :value="$route?->driver_phone" maxlength="30" />
</div>
<div class="space-y-4">
    <x-field :label="__('Bus assistant (optional)')" name="assistant_name" :value="$route?->assistant_name" maxlength="120" />
    <x-field :label="__('Assistant\'s phone (optional)')" name="assistant_phone" :value="$route?->assistant_phone" maxlength="30" />
</div>

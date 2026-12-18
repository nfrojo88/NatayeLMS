<x-field :label="__('Name')" name="name" :value="$plan?->name" required maxlength="80" />
<x-select :label="__('For')" name="audience" required>
    @foreach (\App\Domains\Academy\Enums\Audience::cases() as $audience)
        <option value="{{ $audience->value }}" @selected($plan?->audience === $audience)>{{ $audience->label() }}</option>
    @endforeach
</x-select>
<x-field :label="__('Months')" name="months" type="number" min="1" max="36" :value="$plan?->months" required />
<x-field :label="__('Price in birr')" name="price_birr" type="number" min="0" :value="$plan?->price_birr" required />
<x-field :label="__('Description (optional)')" name="description" :value="$plan?->description" maxlength="200" />

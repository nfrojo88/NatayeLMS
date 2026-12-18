<x-field :label="__('Title')" name="title" :value="$book?->title" required maxlength="200" />
<x-field :label="__('Author (optional)')" name="author" :value="$book?->author" maxlength="150" />
<div class="grid grid-cols-2 gap-3">
    <x-field :label="__('Category (optional)')" name="category" :value="$book?->category" maxlength="60" :hint="__('For example: Science, Stories, Amharic.')" />
    <x-field :label="__('Shelf (optional)')" name="shelf" :value="$book?->shelf" maxlength="30" />
</div>
<div class="grid grid-cols-2 gap-3">
    <x-field :label="__('ISBN (optional)')" name="isbn" :value="$book?->isbn" maxlength="20" />
    <x-field :label="__('Copies')" name="copies" type="number" :value="$book?->copies ?? 1" required min="1" max="500" />
</div>

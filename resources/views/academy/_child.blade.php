{{-- Which child a parent is buying for. $isStudent, $children, optional $hint. --}}
@unless ($isStudent)
    @if ($children->isEmpty())
        <p class="text-sm text-amber-800">{{ __('Your child needs their own Nataye login first. Ask the school to give them one.') }}</p>
    @else
        <x-select :label="__('For which child')" name="student_user_id">
            @foreach ($children as $child)
                <option value="{{ $child->id }}" @selected((int) old('student_user_id') === $child->id)>{{ $child->name }}</option>
            @endforeach
        </x-select>
        @isset($hint) <p class="-mt-2 text-xs text-slate-500">{{ $hint }}</p> @endisset
    @endif
@endunless

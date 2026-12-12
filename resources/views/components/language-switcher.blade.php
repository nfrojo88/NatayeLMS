<form method="POST" action="{{ route('locale.update') }}" {{ $attributes->merge(['class' => 'flex items-center gap-2 text-sm']) }}>
    @csrf
    @foreach (\App\Domains\Localization\Locales::SUPPORTED as $code => $name)
        @if ($code === app()->getLocale())
            <span class="font-medium text-slate-900" aria-current="true">{{ $name }}</span>
        @else
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" class="text-indigo-700 hover:underline">{{ $name }}</button>
        @endif
    @endforeach
</form>

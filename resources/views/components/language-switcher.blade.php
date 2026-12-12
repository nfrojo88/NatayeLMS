<form method="POST" action="{{ route('locale.update') }}" {{ $attributes->merge(['class' => 'inline-flex items-center rounded-xl bg-slate-100 p-1 text-xs font-semibold']) }}>
    @csrf
    @foreach (\App\Domains\Localization\Locales::SUPPORTED as $code => $name)
        @if ($code === app()->getLocale())
            <span class="rounded-lg bg-surface px-3 py-1.5 text-slate-900 shadow-sm" aria-current="true">{{ $name }}</span>
        @else
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" class="rounded-lg px-3 py-1.5 text-slate-500 hover:text-slate-900">{{ $name }}</button>
        @endif
    @endforeach
</form>

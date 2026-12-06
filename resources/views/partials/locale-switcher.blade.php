@php($locales = config('app.locales', []))

@if (count($locales) > 1)
    <div class="rm-btn-on-cobalt gap-2" role="group" aria-label="{{ __('Language') }}">
        @foreach ($locales as $code => $label)
            @php($isCurrent = app()->getLocale() === $code)

            @if (! $loop->first)
                <span aria-hidden="true" class="opacity-70">/</span>
            @endif

            <a
                href="{{ route('profile.locale', $code) }}"
                @class([
                    'uppercase transition hover:text-butter',
                    'text-butter' => $isCurrent,
                ])
                title="{{ $label }}"
                @if ($isCurrent) aria-current="true" @endif
            >{{ $code }}</a>
        @endforeach
    </div>
@endif

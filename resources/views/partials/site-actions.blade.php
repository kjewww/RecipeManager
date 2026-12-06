{{-- Header actions of the public pages: language, theme, login or backend. --}}
@include('partials.locale-switcher')

<button
    type="button"
    class="rm-btn-on-cobalt"
    x-data="themeToggle"
    @click="toggle()"
    :aria-pressed="dark.toString()"
>
    <span x-show="! dark">{{ __('Dark mode') }}</span>
    <span x-show="dark" x-cloak>{{ __('Light mode') }}</span>
</button>

@guest
    <a href="{{ url('/admin/login') }}" class="rm-btn-primary">{{ __('Log in') }}</a>
@endguest

@auth
    <a href="{{ url('/admin') }}" class="rm-btn-primary">{{ __('Backend') }}</a>
@endauth

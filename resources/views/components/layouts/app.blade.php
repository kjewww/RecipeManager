@props([
    'title' => null,
])

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' - '.config('app.name') : config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    @include('partials.fonts')
    <script>
        (function () {
            var theme = localStorage.getItem('theme');

            if (theme === 'dark' || (! theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        }());
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-enamel font-sans text-ink antialiased">
    <header class="bg-cobalt text-white">
        <div class="mx-auto w-full max-w-[1200px] px-5 sm:px-8" x-data="{ menu: false }">
            <nav class="flex items-center justify-between gap-4 py-4 lg:py-6">
                <a href="{{ route('recipes.index') }}" class="font-display text-xl font-extrabold tracking-tight text-white lg:text-[22px]">
                    {{ config('app.name') }}
                </a>

                <button
                    type="button"
                    class="rm-btn-on-cobalt lg:hidden"
                    @click="menu = ! menu"
                    :aria-expanded="menu.toString()"
                    aria-controls="site-menu"
                >
                    {{ __('Menu') }}
                </button>

                <div class="hidden items-center gap-2.5 lg:flex">
                    @include('partials.site-actions')
                </div>
            </nav>

            <div id="site-menu" x-show="menu" x-cloak x-transition class="flex flex-wrap items-center gap-2.5 pb-4 lg:hidden">
                @include('partials.site-actions')
            </div>

            {{ $hero ?? '' }}
        </div>
    </header>

    {{-- Flash messages, e.g. an invalid or mismatched cookbook invitation (Figma "Public – invitation error"). --}}
    @foreach (['error', 'status'] as $flash)
        @if (session($flash))
            <div class="bg-butter text-[#14203f]" role="{{ $flash === 'error' ? 'alert' : 'status' }}">
                <p class="mx-auto w-full max-w-[1200px] px-5 py-3 text-sm font-semibold sm:px-8">{{ session($flash) }}</p>
            </div>
        @endif
    @endforeach

    {{ $slot }}

    {{ $scripts ?? '' }}
</body>
</html>

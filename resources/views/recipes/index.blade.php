<x-layouts.app>
    <x-slot:hero>
        <div class="grid gap-5 pb-8 pt-4 lg:pb-12">
            <h1 class="font-display text-5xl font-extrabold leading-none tracking-tight text-white sm:text-7xl lg:text-[88px]">{{ __('Recipes') }}</h1>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label for="search" class="sr-only">{{ __('Search') }}</label>
                <div class="flex flex-1 items-center gap-3 rounded-field bg-white px-5 py-4 lg:py-[18px]">
                    <img src="{{ asset('images/icons/search.svg') }}" alt="" width="20" height="20" class="hidden shrink-0 sm:block">
                    <input
                        id="search"
                        form="recipe-filters"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="{{ __('Search for recipes...') }}"
                        class="w-full min-w-0 bg-transparent text-[17px] text-[#14203f] outline-none placeholder:text-[#56617a]"
                    >
                </div>

                <div class="flex gap-3">
                    <label @class([
                        'inline-flex cursor-pointer select-none items-center justify-center rounded-button px-5 py-3 text-sm font-semibold transition has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-white',
                        'bg-butter text-[#14203f]' => $quick,
                        'border border-white text-white hover:bg-white/10' => ! $quick,
                    ])>
                        <input type="checkbox" form="recipe-filters" name="quick" value="1" class="sr-only" @checked($quick)>
                        {{ __('Max. 30 min') }}
                    </label>

                    <button type="button" class="rm-btn-on-cobalt lg:hidden" x-data @click="$dispatch('open-filters')" aria-controls="recipe-filter-panel">
                        {{ __('Filters') }}
                    </button>
                </div>
            </div>
        </div>
    </x-slot:hero>

    @php
        $complexityOptions = ['' => __('All'), 'simple' => __('Simple'), 'normal' => __('Normal'), 'difficult' => __('Difficult')];
        $sortOptions = [
            'created_at_desc' => __('Newest first'),
            'created_at_asc' => __('Oldest first'),
            'name_asc' => __('Name A-Z'),
            'name_desc' => __('Name Z-A'),
            'complexity_asc' => __('Difficulty low-high'),
            'complexity_desc' => __('Difficulty high-low'),
        ];
        // The newest recipe on the first page is shown large (Figma "Latest recipe").
        $featured = $recipes->onFirstPage() ? $recipes->first() : null;
        $tiles = $featured ? $recipes->getCollection()->slice(1) : $recipes->getCollection();
    @endphp

    {{-- Every input exists once; the grid places difficulty above the list on mobile and in the sidebar on desktop. --}}
    <form
        id="recipe-filters"
        method="GET"
        action="{{ route('recipes.index') }}"
        data-auto-submit-filters
        class="mx-auto grid w-full max-w-[1200px] gap-8 px-5 pb-20 pt-6 sm:px-8 lg:grid-cols-[196px_minmax(0,1fr)] lg:grid-rows-[auto_1fr] lg:gap-x-14 lg:pt-12"
        x-data="{ filters: false }"
        @open-filters.window="filters = true"
        @keydown.escape.window="filters = false"
    >
        <fieldset class="flex flex-col gap-3 lg:col-start-1 lg:row-start-1">
            <legend class="sr-only font-display text-lg font-bold lg:not-sr-only lg:mb-3">{{ __('Difficulty') }}</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($complexityOptions as $value => $label)
                    <x-filter-chip type="radio" name="complexity" :value="$value" :checked="$complexity === $value">{{ $label }}</x-filter-chip>
                @endforeach
            </div>
        </fieldset>

        {{-- Sidebar on desktop, full-screen dialog on mobile. --}}
        <aside
            id="recipe-filter-panel"
            class="hidden lg:col-start-1 lg:row-start-2 lg:block"
            :class="filters && '!block fixed inset-0 z-40 overflow-y-auto bg-enamel p-6'"
            :role="filters ? 'dialog' : null"
            :aria-modal="filters ? 'true' : null"
            aria-label="{{ __('Filters') }}"
        >
            <div class="flex flex-col gap-8">
                <div class="flex items-center justify-between lg:hidden">
                    <h2 class="font-display text-2xl font-extrabold">{{ __('Filters') }}</h2>
                    <button type="button" class="rm-btn-secondary" @click="filters = false">{{ __('Close') }}</button>
                </div>

                <fieldset class="flex flex-col gap-1">
                    <legend class="mb-1 font-display text-lg font-bold">{{ __('Category') }}</legend>
                    <x-category-option value="" :checked="$selectedCategory === null">{{ __('All categories') }}</x-category-option>
                    @foreach ($categories as $category)
                        <x-category-option :value="$category->id" :checked="$selectedCategory === $category->id">{{ $category->name }}</x-category-option>
                    @endforeach
                </fieldset>

                @if ($tags->isNotEmpty())
                    <fieldset class="flex flex-col">
                        <legend class="mb-3 font-display text-lg font-bold">{{ __('Tags') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($tags as $tag)
                                <x-filter-chip name="tags[]" :value="$tag->id" :checked="in_array($tag->id, $selectedTags, true)">{{ $tag->name }}</x-filter-chip>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <a href="{{ route('recipes.index') }}" class="rm-btn-secondary self-start">{{ __('Reset filters') }}</a>
            </div>
        </aside>

        <section class="flex min-w-0 flex-col gap-8 lg:col-start-2 lg:row-span-2 lg:row-start-1" aria-label="{{ __('Recipes') }}">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="text-base font-semibold">{{ trans_choice(':count recipe|:count recipes', $recipes->total(), ['count' => $recipes->total()]) }}</p>

                <div>
                    <label for="sort" class="sr-only">{{ __('Sort') }}</label>
                    <select id="sort" name="sort" class="cursor-pointer rounded-button border border-line bg-surface py-[11px] pl-[18px] pr-9 text-sm font-semibold text-ink">
                        @foreach ($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedSort === $value)>{{ __('Sort') }}: {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($recipes->isEmpty())
                <x-empty-state>{{ __('No recipes found.') }}</x-empty-state>
            @else
                @if ($featured)
                    <x-recipe-card :recipe="$featured" featured />
                @endif

                @if ($tiles->isNotEmpty())
                    <div class="grid gap-x-6 gap-y-10 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($tiles as $recipe)
                            <x-recipe-card :recipe="$recipe" />
                        @endforeach
                    </div>
                @endif
            @endif

            {{ $recipes->links('pagination.recipes') }}
        </section>
    </form>

    <x-slot:scripts>
        <script>
            (function () {
                const form = document.querySelector('[data-auto-submit-filters]');

                if (! form) {
                    return;
                }

                let searchTimer;

                const submitForm = () => form.requestSubmit();

                // form.elements also covers the search field and the quick toggle in the header.
                Array.from(form.elements).forEach((field) => {
                    if (field.matches('select, input[type="checkbox"], input[type="radio"]')) {
                        field.addEventListener('change', submitForm);
                    }
                });

                const searchInput = form.elements.namedItem('search');

                if (searchInput) {
                    searchInput.addEventListener('input', () => {
                        clearTimeout(searchTimer);
                        searchTimer = window.setTimeout(submitForm, 350);
                    });
                }
            }());
        </script>
    </x-slot:scripts>
</x-layouts.app>

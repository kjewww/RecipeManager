<x-layouts.app :title="$recipe->name">
    @php
        $photoUrls = $recipe->photos->map(fn ($photo) => $photo->url().'?v='.$recipe->updated_at?->timestamp)->values();
        $place = $recipe->category && $recipe->cookbook
            ? __(':category in :cookbook', ['category' => $recipe->category->name, 'cookbook' => $recipe->cookbook->name])
            : ($recipe->category?->name ?? $recipe->cookbook?->name);
        $kicker = collect([
            $place,
            $recipe->author ? __('by :author', ['author' => $recipe->author->name]) : null,
        ])->filter()->implode(', ');
        $summary = collect([
            $recipe->complexity ? __(':complexity difficulty', ['complexity' => $recipe->complexity->label()]) : null,
            $recipe->preparationTimeLabel() ? __('ready in :time', ['time' => $recipe->preparationTimeLabel()]) : null,
        ])->filter()->implode(', ');
        $steps = $recipe->preparationSteps();
        $ungroupedIngredients = $recipe->ingredients->whereNull('ingredient_group_id')->whereNull('ingredient_id');
    @endphp

    <main class="mx-auto flex w-full max-w-[1200px] flex-col gap-10 px-5 pb-24 pt-6 sm:px-8 lg:pt-8">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('recipes.index') }}" class="rm-btn-secondary">← {{ __('Back to recipes') }}</a>

            @can('update', $recipe)
                <a href="{{ \App\Filament\Resources\Recipes\RecipeResource::getUrl('edit', ['record' => $recipe]) }}" class="rm-btn-secondary">{{ __('Edit') }}</a>
            @endcan
        </div>

        <section class="flex flex-col-reverse gap-8 lg:flex-row lg:items-center lg:gap-12">
            <div class="flex min-w-0 flex-1 flex-col gap-5">
                @if ($kicker !== '')
                    <p class="text-[15px] font-semibold text-link">{{ $kicker }}</p>
                @endif

                <h1 class="font-display text-5xl font-extrabold leading-[1.02] tracking-tight sm:text-6xl lg:text-[88px]">{{ $recipe->name }}</h1>

                @if ($summary !== '')
                    <p class="text-lg font-medium">{{ $summary }}</p>
                @endif

                @if ($recipe->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($recipe->tags as $tag)
                            <x-tag-badge :tag="$tag" />
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($photoUrls->count() > 1)
                <div
                    x-data="{
                        images: {{ \Illuminate\Support\Js::from($photoUrls) }},
                        current: 0,
                        touchStartX: null,
                        next() { this.current = (this.current + 1) % this.images.length; },
                        prev() { this.current = (this.current - 1 + this.images.length) % this.images.length; },
                        onTouchStart(event) { this.touchStartX = event.changedTouches[0].clientX; },
                        onTouchEnd(event) {
                            if (this.touchStartX === null) { return; }
                            const deltaX = event.changedTouches[0].clientX - this.touchStartX;
                            this.touchStartX = null;
                            if (Math.abs(deltaX) < 40) { return; }
                            deltaX < 0 ? this.next() : this.prev();
                        },
                    }"
                    class="flex w-full flex-col items-center gap-3.5 lg:w-[640px] lg:shrink-0"
                >
                    <div
                        class="relative aspect-[640/430] w-full touch-pan-y overflow-hidden rounded-[20px] bg-line"
                        @touchstart.passive="onTouchStart($event)"
                        @touchend.passive="onTouchEnd($event)"
                    >
                        <img :src="images[current]" alt="{{ $recipe->name }}" class="size-full object-cover">

                        <button type="button" class="absolute left-4 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white transition hover:bg-[#f7f9f8] active:scale-95" @click="prev()" aria-label="{{ __('Previous image') }}">
                            <img src="{{ asset('images/icons/chevron-left.svg') }}" alt="" width="20" height="20">
                        </button>

                        <button type="button" class="absolute right-4 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white transition hover:bg-[#f7f9f8] active:scale-95" @click="next()" aria-label="{{ __('Next image') }}">
                            <img src="{{ asset('images/icons/chevron-right.svg') }}" alt="" width="20" height="20">
                        </button>
                    </div>

                    <div class="flex gap-2" role="tablist" aria-label="{{ __('Recipe images') }}">
                        <template x-for="(image, index) in images" :key="`dot-${index}`">
                            <button
                                type="button"
                                role="tab"
                                class="h-2 rounded-full transition-all"
                                :class="current === index ? 'w-7 bg-cobalt' : 'w-2 bg-line'"
                                @click="current = index"
                                :aria-label="`{{ __('Image') }} ${index + 1}`"
                                :aria-selected="(current === index).toString()"
                            ></button>
                        </template>
                    </div>
                </div>
            @elseif ($photoUrls->isNotEmpty())
                <img src="{{ $photoUrls->first() }}" alt="{{ $recipe->name }}" class="aspect-[640/430] w-full rounded-[20px] object-cover lg:w-[640px] lg:shrink-0">
            @endif
        </section>

        <div
            class="flex flex-col gap-12 lg:flex-row lg:items-start lg:gap-[72px]"
            x-data="recipeServings({ initial: {{ $recipe->servings ?? 'null' }} })"
        >
            <section class="flex w-full flex-col gap-6 rounded-3xl bg-cobalt p-6 text-white sm:p-8 lg:w-[460px] lg:shrink-0">
                <h2 class="font-display text-[32px] font-extrabold leading-tight">{{ __('Ingredients') }}</h2>

                @if ($recipe->servings)
                    <div class="flex items-center justify-between gap-3 rounded-2xl bg-butter p-3 text-[#14203f]">
                        <button type="button" class="flex size-12 items-center justify-center rounded-full bg-[#14203f] text-2xl font-medium text-white transition hover:opacity-90 disabled:opacity-30" @click="decrease()" :disabled="servings <= 1" aria-label="{{ __('Decrease servings') }}">−</button>

                        <p class="text-center font-display text-[28px] font-bold leading-tight" aria-live="polite">
                            <span x-text="formatServings()">{{ \Illuminate\Support\Number::format($recipe->servings) }}</span>
                            {{ $recipe->serving_type ?: __('servings') }}
                        </p>

                        <button type="button" class="flex size-12 items-center justify-center rounded-full bg-[#14203f] text-2xl font-medium text-white transition hover:opacity-90" @click="increase()" aria-label="{{ __('Increase servings') }}">+</button>
                    </div>

                    <p x-show="changed" x-transition x-cloak class="rounded-field border border-butter px-3.5 py-3 text-[13px] font-medium leading-[19px] text-butter">
                        {{ __('Servings amounts are recalculated automatically and may not be perfectly accurate.') }}
                    </p>
                @endif

                @if ($ungroupedIngredients->isNotEmpty())
                    <ul>
                        @foreach ($ungroupedIngredients as $ingredient)
                            @include('recipes.partials.ingredient', ['ingredient' => $ingredient])
                        @endforeach
                    </ul>
                @endif

                @foreach ($recipe->ingredientGroups as $group)
                    @php($groupIngredients = $recipe->ingredients->where('ingredient_group_id', $group->id)->whereNull('ingredient_id'))

                    <div>
                        <h3 class="pb-1.5 font-display text-lg font-bold text-butter">{{ $group->name }}</h3>

                        <ul>
                            @foreach ($groupIngredients as $ingredient)
                                @include('recipes.partials.ingredient', ['ingredient' => $ingredient])
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </section>

            <section class="flex min-w-0 flex-1 flex-col gap-8 lg:pt-8">
                <h2 class="font-display text-[32px] font-extrabold leading-tight">{{ __('Preparation') }}</h2>

                @if ($steps !== null)
                    <ol class="flex flex-col gap-8">
                        @foreach ($steps as $step)
                            <li class="flex gap-5">
                                <span class="w-8 shrink-0 font-display text-[32px] font-extrabold leading-[34px] text-link" aria-hidden="true">{{ $loop->iteration }}</span>
                                <div class="min-w-0 flex-1 text-lg leading-[30px]">{!! $step !!}</div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="text-lg leading-[30px] [&_a]:text-link [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-line [&_blockquote]:pl-4 [&_h1]:mb-3 [&_h1]:mt-6 [&_h1]:font-display [&_h1]:text-2xl [&_h1]:font-bold [&_h2]:mb-3 [&_h2]:mt-6 [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-bold [&_h3]:mb-2 [&_h3]:mt-5 [&_h3]:font-bold [&_ol]:ml-5 [&_ol]:list-decimal [&_ol]:space-y-3 [&_p]:my-4 [&_ul]:my-4 [&_ul]:ml-5 [&_ul]:list-disc *:first:mt-0 *:last:mb-0">
                        {!! $recipe->instructions !!}
                    </div>
                @endif
            </section>
        </div>
    </main>
</x-layouts.app>

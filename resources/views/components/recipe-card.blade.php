@props([
    'recipe',
    // The large "Latest recipe" card on the first page; otherwise a grid tile.
    'featured' => false,
])

@php
    $photo = $recipe->photos->first();
    $photoUrl = $photo ? $photo->url().'?v='.$recipe->updated_at?->timestamp : null;
    $kicker = $recipe->category && $recipe->cookbook
        ? __(':category in :cookbook', ['category' => $recipe->category->name, 'cookbook' => $recipe->cookbook->name])
        : ($recipe->category?->name ?? $recipe->cookbook?->name);
    $byline = collect([$recipe->author?->name, $recipe->created_at?->isoFormat('D MMM YYYY')])->filter()->implode(', ');
@endphp

@if ($featured)
    <article class="group relative grid overflow-hidden rounded-[20px] border border-line bg-surface md:grid-cols-[minmax(0,500fr)_minmax(0,460fr)] md:items-center">
        <div class="aspect-[4/3] bg-line md:aspect-auto md:h-[360px]">
            @if ($photoUrl)
                <img src="{{ $photoUrl }}" alt="{{ $recipe->name }}" class="size-full object-cover">
            @else
                <div class="grid size-full place-items-center text-sm font-semibold text-muted">{{ __('No image') }}</div>
            @endif
        </div>

        <div class="flex flex-col items-start gap-3.5 px-6 py-6 md:px-9">
            @if ($kicker)
                <p class="text-sm font-semibold text-link">{{ $kicker }}</p>
            @endif

            <h2 class="font-display text-4xl font-extrabold leading-tight lg:text-5xl">{{ $recipe->name }}</h2>

            @if ($excerpt = $recipe->excerpt())
                <p class="text-base leading-[25px] text-muted">{{ $excerpt }}</p>
            @endif

            <x-recipe-meta :recipe="$recipe" with-servings class="text-[15px] font-semibold" />

            @if ($byline !== '')
                <p class="text-[13px] text-muted">{{ $byline }}</p>
            @endif

            <a href="{{ route('recipes.show', $recipe) }}" class="rm-btn-primary after:absolute after:inset-0">{{ __('View recipe') }}</a>
        </div>
    </article>
@else
    <article class="group relative flex flex-col gap-2.5">
        <div class="h-[236px] overflow-hidden rounded-[14px] bg-line">
            @if ($photoUrl)
                <img src="{{ $photoUrl }}" alt="{{ $recipe->name }}" class="size-full object-cover transition duration-300 group-hover:scale-105">
            @else
                <div class="grid size-full place-items-center text-sm font-semibold text-muted">{{ __('No image') }}</div>
            @endif
        </div>

        @if ($kicker)
            <p class="text-[13px] font-semibold text-link">{{ $kicker }}</p>
        @endif

        <h2 class="font-display text-2xl font-bold leading-tight">
            <a href="{{ route('recipes.show', $recipe) }}" class="after:absolute after:inset-0 group-hover:underline">{{ $recipe->name }}</a>
        </h2>

        @if ($excerpt = $recipe->excerpt())
            <p class="text-sm leading-[21px] text-muted">{{ $excerpt }}</p>
        @endif

        <x-recipe-meta :recipe="$recipe" class="text-sm font-semibold" />

        @if ($byline !== '')
            <p class="text-xs text-muted">{{ $byline }}</p>
        @endif
    </article>
@endif

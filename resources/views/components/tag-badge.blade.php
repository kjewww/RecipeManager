@props(['tag'])

<a href="{{ route('recipes.index', ['tags' => [$tag->id]]) }}" class="rm-chip">
    {{ $tag->name }}
</a>

@props(['recipe', 'withServings' => false])

{{-- "Normal, 1 h 15 min, serves 6" --}}
@php
    $parts = array_filter([
        $recipe->complexity?->label(),
        $recipe->preparationTimeLabel(),
        $withServings && $recipe->servings ? trans_choice('serves :count', (int) $recipe->servings, ['count' => \Illuminate\Support\Number::format($recipe->servings)]) : null,
    ]);
@endphp

@if ($parts !== [])
    <p {{ $attributes }}>{{ implode(', ', $parts) }}</p>
@endif

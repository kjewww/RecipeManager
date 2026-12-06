@php
    $alternatives = $ingredient->ingredients;
    $unitOf = fn ($item) => $item->unit ? [
        'name' => $item->unit->name,
        'nameShortcut' => $item->unit->name_shortcut,
        'namePlural' => $item->unit->name_plural,
        'namePluralShortcut' => $item->unit->name_plural_shortcut,
    ] : null;
@endphp

{{-- One row of the cobalt ingredient panel: amount column, then food and attributes; alternatives below. --}}
<li class="flex flex-col gap-1 border-t border-white/20 py-[11px]">
    <div
        class="flex gap-3 text-[15px]"
        x-data="{
            amount: {{ \Illuminate\Support\Js::from($ingredient->amount) }},
            amountMax: {{ \Illuminate\Support\Js::from($ingredient->amount_max) }},
            unit: {{ \Illuminate\Support\Js::from($unitOf($ingredient)) }},
        }"
    >
        <span class="w-20 shrink-0 font-bold" x-text="formatAmount(amount, amountMax, unit)"></span>
        <span class="min-w-0 flex-1 leading-[21px]">
            {{ $ingredient->food?->name }}
            @if ($ingredient->ingredientAttributes->isNotEmpty())
                ({{ $ingredient->ingredientAttributes->pluck('name')->implode(', ') }})
            @endif
        </span>
    </div>

    @foreach ($alternatives as $alternative)
        <p
            class="pl-[92px] text-[13px] text-[#d9e0e8]"
            x-data="{
                amount: {{ \Illuminate\Support\Js::from($alternative->amount) }},
                amountMax: {{ \Illuminate\Support\Js::from($alternative->amount_max) }},
                unit: {{ \Illuminate\Support\Js::from($unitOf($alternative)) }},
            }"
        >
            {{ __('or') }}
            <span x-text="formatAmount(amount, amountMax, unit)"></span>
            {{ $alternative->food?->name }}
            @if ($alternative->ingredientAttributes->isNotEmpty())
                ({{ $alternative->ingredientAttributes->pluck('name')->implode(', ') }})
            @endif
        </p>
    @endforeach
</li>

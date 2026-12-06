@props([
    'name',
    'value',
    'type' => 'checkbox',
    'checked' => false,
])

{{-- Figma "Chip": white with a line border, cobalt when selected. --}}
<label @class(['rm-chip', 'rm-chip-selected' => $checked])>
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" class="sr-only" @checked($checked)>
    {{ $slot }}
</label>

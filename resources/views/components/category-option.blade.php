@props([
    'value',
    'checked' => false,
])

<label @class([
    'cursor-pointer rounded-md px-3 py-[9px] text-sm transition has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-cobalt',
    'bg-cobalt font-semibold text-white' => $checked,
    'font-medium text-ink hover:bg-line/60' => ! $checked,
])>
    <input type="radio" name="category" value="{{ $value }}" class="sr-only" @checked($checked)>
    {{ $slot }}
</label>

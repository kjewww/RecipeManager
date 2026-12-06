@php($stats = $this->stats())

<x-filament-widgets::widget>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="flex flex-col gap-1 rounded-card bg-cobalt px-6 py-5">
            <span class="font-display text-5xl font-extrabold text-white">{{ \Illuminate\Support\Number::format($stats['recipes']) }}</span>
            <span class="text-[15px] font-semibold text-butter">{{ __('Recipes') }}</span>
        </div>

        <div class="flex flex-col gap-1 rounded-card border border-line bg-surface px-6 py-5">
            <span class="font-display text-5xl font-extrabold text-ink">{{ \Illuminate\Support\Number::format($stats['cookbooks']) }}</span>
            <span class="text-[15px] font-semibold text-muted">{{ __('Cookbooks') }}</span>
        </div>

        <div class="flex flex-col gap-1 rounded-card border border-line bg-surface px-6 py-5">
            <span class="font-display text-5xl font-extrabold text-ink">{{ \Illuminate\Support\Number::format($stats['invitations']) }}</span>
            <span class="text-[15px] font-semibold text-muted">{{ __('Pending invitations') }}</span>
        </div>
    </div>
</x-filament-widgets::widget>

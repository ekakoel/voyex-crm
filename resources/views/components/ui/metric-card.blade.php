@props([
    'title' => null,
    'value' => null,
    'description' => null,
    'icon' => 'fa-solid fa-chart-simple',
    'tone' => 'teal',
])

<div {{ $attributes->class(['app-card', 'app-kpi-card', 'app-kpi-card--' . $tone]) }}>
    <span class="app-kpi-icon" aria-hidden="true">
        <i class="{{ $icon }}"></i>
    </span>

    <div class="app-kpi-value">
        {{ $value }}
    </div>

    @if (filled($title))
        <p class="app-kpi-label">{{ $title }}</p>
    @endif

    @if (filled($description))
        <p class="app-kpi-caption">{{ $description }}</p>
    @endif
</div>

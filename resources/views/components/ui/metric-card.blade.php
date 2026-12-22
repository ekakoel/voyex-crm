@props([
    'title' => null,
    'value' => null,
    'description' => null,
    'icon' => null,
    'tone' => null,
])

@php
    $metricKey = strtolower((string) $title);
    $metricIcons = [
        'customer' => 'fa-solid fa-users',
        'inquir' => 'fa-solid fa-inbox',
        'itinerar' => 'fa-solid fa-route',
        'quotation' => 'fa-solid fa-file-invoice-dollar',
        'booking' => 'fa-solid fa-calendar-check',
        'invoice' => 'fa-solid fa-receipt',
        'payment' => 'fa-solid fa-credit-card',
        'vendor' => 'fa-solid fa-handshake',
        'activit' => 'fa-solid fa-person-hiking',
        'transport' => 'fa-solid fa-bus',
        'guest' => 'fa-solid fa-user-group',
        'pending' => 'fa-solid fa-clock',
        'overdue' => 'fa-solid fa-triangle-exclamation',
        'approved' => 'fa-solid fa-circle-check',
        'active' => 'fa-solid fa-circle-check',
        'upcoming' => 'fa-solid fa-plane-departure',
        'ready' => 'fa-solid fa-calendar-check',
    ];
    $metricTones = [
        'customer' => 'indigo',
        'inquir' => 'amber',
        'itinerar' => 'violet',
        'quotation' => 'teal',
        'booking' => 'emerald',
        'invoice' => 'sky',
        'payment' => 'cyan',
        'vendor' => 'slate',
        'activit' => 'emerald',
        'transport' => 'sky',
        'guest' => 'violet',
        'pending' => 'amber',
        'overdue' => 'rose',
        'approved' => 'emerald',
        'active' => 'emerald',
        'upcoming' => 'sky',
        'ready' => 'emerald',
    ];

    $resolvedIcon = $icon;
    $resolvedTone = $tone ?: 'teal';

    foreach ($metricIcons as $keyword => $mappedIcon) {
        if (str_contains($metricKey, $keyword)) {
            $resolvedIcon ??= $mappedIcon;
            $resolvedTone = $tone ?: ($metricTones[$keyword] ?? 'teal');
            break;
        }
    }

    $resolvedIcon ??= 'fa-solid fa-chart-simple';
@endphp

<div {{ $attributes->class(['app-card', 'app-kpi-card', 'app-kpi-card--' . $resolvedTone]) }}>
    <span class="app-kpi-icon" aria-hidden="true">
        <i class="{{ $resolvedIcon }}"></i>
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

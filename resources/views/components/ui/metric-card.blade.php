@props([
    'title' => null,
    'value' => null,
    'description' => null,
    'icon' => null,
    'tone' => null,
    'metricKey' => null,
    'format' => null,
    'suffix' => '',
    'decimals' => 0,
    'href' => null,
])

@php
    $allowedTones = ['slate', 'teal', 'sky', 'indigo', 'violet', 'emerald', 'amber', 'rose', 'cyan', 'lime'];
    $toneAliases = [
        'tael' => 'teal',
        'gray' => 'slate',
        'grey' => 'slate',
        'orange' => 'amber',
        'red' => 'rose',
        'green' => 'emerald',
        'blue' => 'sky',
        'purple' => 'violet',
    ];

    $metricIcons = [
        'customer' => 'fa-solid fa-users',
        'inquir' => 'fa-solid fa-inbox',
        'itinerar' => 'fa-solid fa-route',
        'quotation' => 'fa-solid fa-file-invoice-dollar',
        'booking' => 'fa-solid fa-calendar-check',
        'invoice' => 'fa-solid fa-receipt',
        'payment' => 'fa-solid fa-credit-card',
        'vendor' => 'fa-solid fa-handshake',
        'activity' => 'fa-solid fa-person-hiking',
        'guest' => 'fa-solid fa-user-group',
        'role' => 'fa-solid fa-user-shield',
        'permission' => 'fa-solid fa-key',
        'transport' => 'fa-solid fa-bus',
        'hotel' => 'fa-solid fa-bed',
        'airport' => 'fa-solid fa-plane-departure',
        'destination' => 'fa-solid fa-map-location-dot',
        'company' => 'fa-solid fa-building',
        'individual' => 'fa-solid fa-user',
        'countr' => 'fa-solid fa-flag',
        'revenue' => 'fa-solid fa-wallet',
        'conversion' => 'fa-solid fa-chart-line',
        'follow' => 'fa-solid fa-bell',
        'overdue' => 'fa-solid fa-triangle-exclamation',
        'pending' => 'fa-solid fa-clock',
        'confirmed' => 'fa-solid fa-circle-check',
        'rejected' => 'fa-solid fa-circle-xmark',
        'inactive' => 'fa-solid fa-circle-xmark',
        'active' => 'fa-solid fa-circle-check',
        'approved' => 'fa-solid fa-circle-check',
        'archived' => 'fa-solid fa-box-archive',
        'draft' => 'fa-solid fa-file-lines',
        'published' => 'fa-solid fa-globe',
        'converted' => 'fa-solid fa-right-left',
        'proforma' => 'fa-solid fa-file-invoice',
        'final' => 'fa-solid fa-file-circle-check',
        'unpaid' => 'fa-solid fa-wallet',
        'valid' => 'fa-solid fa-hourglass-half',
        'sent' => 'fa-solid fa-paper-plane',
        'adult' => 'fa-solid fa-user',
        'child' => 'fa-solid fa-child',
        'used' => 'fa-solid fa-circle-check',
        'cancel' => 'fa-solid fa-ban',
        'adjust' => 'fa-solid fa-sliders',
        'ready' => 'fa-solid fa-calendar-check',
        'new' => 'fa-solid fa-circle-plus',
        'total' => 'fa-solid fa-layer-group',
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
        'activity' => 'emerald',
        'guest' => 'violet',
        'role' => 'indigo',
        'permission' => 'slate',
        'transport' => 'sky',
        'hotel' => 'cyan',
        'airport' => 'sky',
        'destination' => 'teal',
        'company' => 'indigo',
        'individual' => 'sky',
        'countr' => 'teal',
        'revenue' => 'emerald',
        'conversion' => 'indigo',
        'follow' => 'amber',
        'overdue' => 'rose',
        'pending' => 'amber',
        'confirmed' => 'emerald',
        'rejected' => 'rose',
        'inactive' => 'rose',
        'active' => 'emerald',
        'approved' => 'emerald',
        'archived' => 'slate',
        'draft' => 'slate',
        'published' => 'sky',
        'converted' => 'emerald',
        'proforma' => 'sky',
        'final' => 'violet',
        'unpaid' => 'amber',
        'valid' => 'amber',
        'sent' => 'sky',
        'adult' => 'emerald',
        'child' => 'sky',
        'used' => 'emerald',
        'cancel' => 'rose',
        'adjust' => 'amber',
        'ready' => 'emerald',
        'new' => 'sky',
        'total' => 'slate',
    ];

    $resolvedIcon = null;
    $rawIcon = trim((string) ($icon ?? ''));
    if ($rawIcon !== '') {
        if (str_starts_with($rawIcon, 'fa-')) {
            $resolvedIcon = 'fa-solid '.$rawIcon;
        } elseif (str_contains($rawIcon, ' ')) {
            $resolvedIcon = $rawIcon;
        } else {
            $resolvedIcon = 'fa-solid fa-'.$rawIcon;
        }
    }

    $resolvedTone = null;
    $rawTone = strtolower(trim((string) ($tone ?? '')));
    if ($rawTone !== '') {
        $rawTone = $toneAliases[$rawTone] ?? $rawTone;
        if (! in_array($rawTone, $allowedTones, true)) {
            foreach ($toneAliases as $alias => $canonical) {
                if (str_contains($rawTone, $alias)) {
                    $rawTone = $canonical;
                    break;
                }
            }
        }
        if (! in_array($rawTone, $allowedTones, true)) {
            foreach ($allowedTones as $candidate) {
                if (str_contains($rawTone, $candidate)) {
                    $rawTone = $candidate;
                    break;
                }
            }
        }
        if (in_array($rawTone, $allowedTones, true)) {
            $resolvedTone = $rawTone;
        }
    }

    $resolvedKey = strtolower(trim((string) ($metricKey ?? $title)));
    foreach ($metricIcons as $keyword => $mappedIcon) {
        if (str_contains($resolvedKey, $keyword)) {
            $resolvedIcon ??= $mappedIcon;
            $resolvedTone ??= $metricTones[$keyword] ?? 'teal';
            break;
        }
    }

    $resolvedIcon ??= 'fa-solid fa-chart-simple';
    $resolvedTone ??= 'teal';
    $isSlotValue = $value instanceof \Illuminate\View\ComponentSlot;
@endphp

@if (filled($href))
    <a href="{{ $href }}" {{ $attributes->class(['app-card', 'app-kpi-card', 'app-kpi-card--'.$resolvedTone]) }} data-progressive-item>
        <p class="app-kpi-label">{{ filled($title) ? $title : '-' }}</p>
        <span class="app-kpi-icon" aria-hidden="true">
            <i class="{{ $resolvedIcon }}"></i>
        </span>
        <div class="app-kpi-value">
            @if ($isSlotValue)
                {{ $value }}
            @elseif ($format === 'money')
                <x-money :amount="(float) ($value ?? 0)" currency="IDR" target-currency="IDR" target-symbol="Rp" />
            @elseif ($format === 'number')
                {{ number_format((float) ($value ?? 0), (int) $decimals, '.', ',') }}{{ $suffix }}
            @else
                {{ $value }}
            @endif
        </div>
        @if (filled($description))
            <p class="app-kpi-caption">{{ $description }}</p>
        @endif
    </a>
@else
    <article {{ $attributes->class(['app-card', 'app-kpi-card', 'app-kpi-card--'.$resolvedTone]) }} data-progressive-item>
        <p class="app-kpi-label">{{ filled($title) ? $title : '-' }}</p>
        <span class="app-kpi-icon" aria-hidden="true">
            <i class="{{ $resolvedIcon }}"></i>
        </span>
        <div class="app-kpi-value">
            @if ($isSlotValue)
                {{ $value }}
            @elseif ($format === 'money')
                <x-money :amount="(float) ($value ?? 0)" currency="IDR" target-currency="IDR" target-symbol="Rp" />
            @elseif ($format === 'number')
                {{ number_format((float) ($value ?? 0), (int) $decimals, '.', ',') }}{{ $suffix }}
            @else
                {{ $value }}
            @endif
        </div>
        @if (filled($description))
            <p class="app-kpi-caption">{{ $description }}</p>
        @endif
    </article>
@endif

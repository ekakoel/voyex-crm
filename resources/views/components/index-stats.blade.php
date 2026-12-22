@props(['cards' => []])

@if (!empty($cards))
    <div {{ $attributes->merge(['class' => 'app-card-grid']) }}>
        @foreach ($cards as $card)
            @php
                $key = strtolower((string) ($card['key'] ?? $card['label'] ?? ''));
                $label = (string) ($card['label'] ?? '-');
                $value = (int) ($card['value'] ?? 0);
                $caption = (string) ($card['caption'] ?? 'total');
                $tone = (string) ($card['tone'] ?? 'slate');
                $colorMap = [
                    'total' => 'slate',
                    'all' => 'slate',
                    'active' => 'emerald',
                    'approved' => 'emerald',
                    'processed' => 'emerald',
                    'enabled' => 'emerald',
                    'inactive' => 'rose',
                    'rejected' => 'rose',
                    'disabled' => 'rose',
                    'pending' => 'amber',
                    'draft' => 'slate',
                    'final' => 'violet',
                    'vendors' => 'teal',
                    'attractions' => 'sky',
                    'airports' => 'sky',
                    'transports' => 'cyan',
                    'customers' => 'indigo',
                    'inquiries' => 'amber',
                    'quotations' => 'teal',
                    'bookings' => 'emerald',
                    'invoices' => 'violet',
                    'sales' => 'indigo',
                    'revenue' => 'emerald',
                    'payments' => 'teal',
                    'expenses' => 'rose',
                    'countries' => 'sky',
                    'top-country' => 'violet',
                ];
                $iconMap = [
                    'total' => 'fa-layer-group',
                    'all' => 'fa-layer-group',
                    'active' => 'fa-circle-check',
                    'approved' => 'fa-circle-check',
                    'processed' => 'fa-circle-check',
                    'enabled' => 'fa-toggle-on',
                    'inactive' => 'fa-circle-xmark',
                    'rejected' => 'fa-circle-xmark',
                    'disabled' => 'fa-toggle-off',
                    'pending' => 'fa-clock',
                    'draft' => 'fa-file-lines',
                    'final' => 'fa-award',
                    'vendors' => 'fa-handshake',
                    'attractions' => 'fa-landmark',
                    'airports' => 'fa-plane-departure',
                    'transports' => 'fa-bus',
                    'customers' => 'fa-users',
                    'inquiries' => 'fa-envelope-open-text',
                    'quotations' => 'fa-file-invoice-dollar',
                    'bookings' => 'fa-calendar-check',
                    'invoices' => 'fa-receipt',
                    'sales' => 'fa-chart-line',
                    'revenue' => 'fa-sack-dollar',
                    'payments' => 'fa-credit-card',
                    'expenses' => 'fa-file-invoice',
                    'countries' => 'fa-flag',
                    'top-country' => 'fa-location-dot',
                ];
                $iconClass = $iconMap[$key] ?? 'fa-chart-pie';
                $colorKey = (string) ($card['color'] ?? $colorMap[$key] ?? $tone);
            @endphp
            <div class="app-card app-kpi-card app-kpi-card--{{ $colorKey }}">
                <span class="app-kpi-icon" aria-hidden="true">
                    <i class="fa-solid {{ $iconClass }}"></i>
                </span>
                <div class="app-kpi-value">{{ number_format($value) }}</div>
                <p class="app-kpi-label">{{ ui_phrase($label) }}</p>
                <p class="app-kpi-caption">{{ ui_phrase($caption) }}</p>
            </div>
        @endforeach
    </div>
@endif

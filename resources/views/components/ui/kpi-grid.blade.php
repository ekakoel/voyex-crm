@props([
    'cards' => null,
    'limit' => null,
])

@php
    $resolvedCards = $cards !== null ? collect($cards) : null;
    if ($resolvedCards !== null && $limit !== null) {
        $resolvedCards = $resolvedCards->take((int) $limit);
    }
@endphp

@if ($resolvedCards !== null)
    @if ($resolvedCards->isNotEmpty())
        <div {{ $attributes->class(['app-kpi-grid']) }}>
            @foreach ($resolvedCards as $card)
                @php
                    $cardValue = $card['value'] ?? 0;
                    $cardFormat = $card['format'] ?? ((is_int($cardValue) || is_float($cardValue)) ? 'number' : null);
                    $cardDescription = $card['caption'] ?? $card['description'] ?? null;
                @endphp
                <x-ui.metric-card
                    :title="(string) ($card['label'] ?? $card['title'] ?? '-')"
                    :value="$cardValue"
                    :description="filled($cardDescription) ? (string) $cardDescription : null"
                    :icon="$card['icon'] ?? null"
                    :tone="$card['color'] ?? $card['tone'] ?? null"
                    :metric-key="$card['key'] ?? null"
                    :format="$cardFormat"
                    :suffix="(string) ($card['suffix'] ?? '')"
                    :decimals="(int) ($card['decimals'] ?? 0)"
                    :href="$card['href'] ?? null"
                />
            @endforeach
        </div>
    @endif
@else
    <div {{ $attributes->class(['app-kpi-grid']) }}>
        {{ $slot }}
    </div>
@endif

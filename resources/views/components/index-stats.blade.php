@props([
    'cards' => [],
    'limit' => null,
])

@if (! empty($cards))
    <x-ui.kpi-grid :cards="$cards" :limit="$limit" />
@endif

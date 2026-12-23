@if(!empty($masterDataKpis))
    @php
        $masterDataTones = [
            'handshake' => 'slate',
            'map-location-dot' => 'teal',
            'person-hiking' => 'emerald',
            'bus' => 'sky',
            'landmark' => 'amber',
            'utensils' => 'rose',
            'plane-departure' => 'indigo',
        ];
        $kpiCards = collect($masterDataKpis)->map(fn ($card) => [
            'label' => $card['label'] ?? '-',
            'value' => (int) ($card['value'] ?? 0),
            'icon' => $card['icon'] ?? null,
            'tone' => $card['color'] ?? ($masterDataTones[$card['icon'] ?? ''] ?? 'teal'),
            'key' => $card['key'] ?? ($card['icon'] ?? null),
            'href' => isset($card['route']) && Route::has($card['route']) ? route($card['route']) : null,
        ])->all();
    @endphp
    <div>
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Master Data Catalog') }}</h2>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ ui_phrase('Total records for each catalog') }}</span>
        </div>
        <x-ui.kpi-grid class="mt-3" :cards="$kpiCards" data-progressive-group />
    </div>
@else
    <p class="text-sm text-slate-500 dark:text-slate-400" data-progressive-item>{{ ui_phrase('No access to master data KPI.') }}</p>
@endif

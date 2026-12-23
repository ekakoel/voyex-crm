@if(!empty($operationalKpis))
    @php
        $kpiCards = collect($operationalKpis)->map(fn ($card) => [
            'label' => $card['label'] ?? '-',
            'value' => (int) ($card['value'] ?? 0),
            'icon' => $card['icon'] ?? null,
            'tone' => $card['color'] ?? null,
            'key' => $card['key'] ?? ($card['icon'] ?? null),
        ])->all();
    @endphp
    <div>
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Operational Overview') }}</h2>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ ui_phrase('Sales & booking metrics') }}</span>
        </div>
        <x-ui.kpi-grid class="mt-3" :cards="$kpiCards" data-progressive-group />
    </div>
@else
    <p class="text-sm text-slate-500 dark:text-slate-400" data-progressive-item>{{ ui_phrase('No access to operational KPI.') }}</p>
@endif

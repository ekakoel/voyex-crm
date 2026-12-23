@extends('layouts.master')
@section('page_title', ui_phrase('Roles'))
@section('page_subtitle', ui_phrase('Manage access roles and permission grouping.'))
@section('page_actions')
    @can('module.role_manager.create')
        <a href="{{ route('roles.create') }}" class="btn-primary">{{ ui_phrase('Add Role') }}</a>
    @endcan
@endsection
@section('content')
    <div class="space-y-6 module-page module-page--roles" data-roles-index data-page-spinner="off">
        <x-ui.kpi-grid :cards="collect($statsCards ?? [])->map(fn ($card) => [
            'label' => ui_phrase((string) ($card['label'] ?? '-')),
            'value' => (int) ($card['value'] ?? 0),
            'caption' => filled($card['caption'] ?? null) ? ui_phrase((string) $card['caption']) : null,
            'tone' => $card['tone'] ?? null,
            'key' => $card['key'] ?? null,
        ])->all()" />
        <div class="module-grid-main" data-roles-index-results-wrap>
                <div class="app-card p-5">
                    <form
                        method="GET"
                        action="{{ route('roles.index') }}"
                        class="grid grid-cols-1 items-center gap-3 sm:grid-cols-[minmax(0,1fr)_auto_auto]"
                        data-roles-index-form
                        data-filter-min-text="3"
                        data-disable-submit-lock="1"
                        data-page-spinner="off"
                    >
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search', $search ?? '') }}"
                            class="app-input"
                            placeholder="{{ ui_phrase('Search') }}"
                            data-roles-filter-input
                            data-filter-min-text="3"
                        >
                        <select name="per_page" class="app-input" data-roles-filter-input>
                            @foreach ([10,25,50,100] as $size)
                                <option value="{{ $size }}" @selected((string) request('per_page', 10) === (string) $size)>{{ ui_phrase(':size/page', ['size' => $size]) }}</option>
                            @endforeach
                        </select>
                        <div class="flex h-[42px] items-center gap-2 filter-actions">
                            <a href="{{ route('roles.index') }}" class="btn-secondary h-[42px] rounded-[var(--app-radius-sm)] px-4" data-roles-filter-reset>{{ ui_phrase('Reset') }}</a>
                        </div>
                    </form>
                </div>
                @include('modules.roles.partials._index-results', ['roles' => $roles])
        </div>
    </div>
@endsection



@extends('layouts.master')

@section('page_title', ui_phrase('Manager Dashboard'))
@section('page_subtitle', ui_phrase('Lead team execution, control approval queue, and keep pipeline healthy.'))
@section('page_actions')
    <div class="flex items-center gap-2">
        @if($canInquiries)
            <a href="{{ route('inquiries.create') }}" class="btn-primary-sm">
                <i class="fa-solid fa-plus-circle mr-1"></i>{{ ui_phrase('New Inquiry') }}
            </a>
        @endif
        @if($canQuotations)
            <a href="{{ route('quotations.index') }}" class="btn-secondary-sm">
                {{ ui_phrase('View Quotations') }}
            </a>
        @endif
        <span class="text-xs text-slate-500 dark:text-slate-400">{{ ui_phrase('Updated:') }} <x-local-time :value="now()" /></span>
    </div>
@endsection

@section('content')
<div class="sa-wrap rounded-3xl border border-slate-200/80 bg-slate-100/70 p-3 dark:border-slate-700 dark:bg-slate-900/60" data-progressive-dashboard>
    @if(($needsManagerApprovalCount ?? 0) > 0)
        <div class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
            {{ ui_phrase(':count quotation(s) are waiting for your approval.', ['count' => number_format((int) $needsManagerApprovalCount)]) }}
        </div>
    @endif

    <div class="space-y-3">
            <div data-progressive-group>
            <x-ui.kpi-grid :cards="$statsCards ?? []" />
        </div>

        @if (!empty($supervisorNotifications))
            <section aria-labelledby="supervisor-notifications-title" class="space-y-2" data-progressive-group>
                <h2 id="supervisor-notifications-title" class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                    {{ ui_phrase('Supervisor Notifications') }}
                </h2>
                <div class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($supervisorNotifications as $notification)
                        @php
                            $notificationTitle = match ($notification['key']) {
                                'unattended_inquiries' => 'Unattended Inquiries',
                                'overdue_inquiries' => 'Overdue Inquiries',
                                'quotations_pending' => 'Quotations Pending',
                                'customer_followups_due' => 'Customer Follow-ups Due',
                                'overdue_followups' => 'Overdue Follow-ups',
                                default => 'Action Required',
                            };
                            $notificationDescription = match ($notification['key']) {
                                'unattended_inquiries' => 'Active inquiries have no assigned handler. Assign an owner and ensure the customer receives a response.',
                                'overdue_inquiries' => 'Active inquiries passed their quotation deadline without a sent quotation. Review the inquiry and contact the customer.',
                                'quotations_pending' => 'Quotations are waiting for validation. Review the pending quotation queue.',
                                'customer_followups_due' => 'Customer follow-ups are due today. Review the scheduled follow-up and record the outcome.',
                                'overdue_followups' => 'Scheduled customer follow-ups have passed their due date. Review and complete the outstanding follow-up.',
                                default => 'Review the outstanding work.',
                            };
                            $notificationTone = match ($notification['tone']) {
                                'rose' => 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-200',
                                'amber' => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200',
                                default => 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-800 dark:bg-sky-950/30 dark:text-sky-200',
                            };
                        @endphp
                        <article class="rounded-xl border p-3 {{ $notificationTone }}" data-progressive-item>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold">{{ ui_phrase($notificationTitle) }}</h3>
                                    <p class="mt-1 text-xs leading-5 opacity-90">{{ ui_phrase($notificationDescription) }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-white/70 px-2.5 py-1 text-sm font-bold tabular-nums dark:bg-slate-900/60">
                                    {{ number_format($notification['count']) }}
                                </span>
                            </div>
                            <a href="{{ $notification['url'] }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold underline underline-offset-2">
                                {{ ui_phrase('Review now') }}
                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 gap-3 xl:grid-cols-12">
            <section class="xl:col-span-8 space-y-3" data-progressive-group>
                @if($canQuotations)
                    <div class="sa-card p-5" data-progressive-item>
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Approval Pipeline') }}</h2>
                            <a href="{{ route('quotations.index', ['status' => 'pending']) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-300">
                                {{ ui_phrase('Open Quotation List') }}
                            </a>
                        </div>
                        <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3 text-xs">
                            <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900">
                                <p class="text-slate-500 dark:text-slate-400">{{ ui_phrase('Step 1: First Approval') }}</p>
                                <p class="mt-1 text-lg font-semibold text-slate-800 dark:text-slate-100">{{ number_format((int) ($needsReservationApprovalCount ?? 0)) }}</p>
                                <p class="text-slate-500 dark:text-slate-400">{{ ui_phrase('No non-creator approval yet') }}</p>
                            </div>
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 dark:border-amber-700 dark:bg-amber-900/20">
                                <p class="text-amber-700 dark:text-amber-300">{{ ui_phrase('My Approval Queue') }}</p>
                                <p class="mt-1 text-lg font-semibold text-amber-800 dark:text-amber-200">{{ number_format((int) ($needsManagerApprovalCount ?? 0)) }}</p>
                                <p class="text-amber-700 dark:text-amber-300">{{ ui_phrase('Need your approval') }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900">
                                <p class="text-slate-500 dark:text-slate-400">{{ ui_phrase('Step 2: Final Approval') }}</p>
                                <p class="mt-1 text-lg font-semibold text-slate-800 dark:text-slate-100">{{ number_format((int) ($needsDirectorApprovalCount ?? 0)) }}</p>
                                <p class="text-slate-500 dark:text-slate-400">{{ ui_phrase('Already has 1 non-creator approval') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="sa-card p-5" data-progressive-item>
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Manager Approval Queue') }}</h2>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ ui_phrase('Prioritized by validity date') }}</span>
                        </div>
                        <div class="mt-3 space-y-2 text-xs">
                            @forelse($managerApprovalQueue as $quotation)
                                <div class="rounded-xl border border-slate-200 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-900" data-progressive-item>
                                    @php
                                        $quotationCurrencyCode = strtoupper((string) ($quotation->currency_code ?? 'IDR'));
                                        $quotationCurrencySymbol = \\App\\Support\\Currency::symbol($quotationCurrencyCode, $quotation->currency_symbol);
                                        $quotationExchangeRate = \App\Support\Currency::snapshotRate($quotationCurrencyCode, $quotation->exchange_rate_to_idr);
                                        $quotationRateLabel = \App\Support\Currency::formatRate($quotationExchangeRate);
                                    @endphp
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $quotation->quotation_number }}</p>
                                            <p class="text-slate-500 dark:text-slate-400">{{ $quotation->inquiry?->customer?->name ?? ui_phrase('Customer not set') }}</p>
                                        </div>
                                        <div class="text-right">
                                            <x-ui.transaction-money :amount="(float) ($quotation->final_amount ?? 0)" :quotation="$quotation" dual />
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $quotationCurrencySymbol }} {{ $quotationCurrencyCode }} @if ($quotationCurrencyCode !== 'IDR') · 1 {{ $quotationCurrencyCode }} = IDR {{ $quotationRateLabel }} @endif</p>
                                            <p class="text-slate-500 dark:text-slate-400">{{ ui_phrase('Validity:') }} {{ $quotation->validity_date?->format('Y-m-d') ?? '-' }}</p>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <a href="{{ route('quotations.show', $quotation) }}" class="inline-flex items-center rounded-lg border border-indigo-300 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 hover:bg-indigo-50 dark:border-indigo-700 dark:text-indigo-300 dark:hover:bg-indigo-900/20">
                                            {{ ui_phrase('Review Quotation') }}
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ ui_phrase('No quotation is currently waiting for manager approval.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif

                @if($canInquiries || $canQuotations || $canItineraries || $canBookings)
                    <div class="sa-card p-5" data-progressive-item>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Team Funnel') }}</h2>
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
                            @forelse($funnel as $stage)
                                <div class="app-card p-3 text-center" data-progressive-item>
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $stage['label'] }}</p>
                                    <p class="mt-1 text-xl font-bold text-slate-800 dark:text-slate-100">
                                        @if(($stage['is_percent'] ?? false) === true)
                                            {{ number_format((float) $stage['value'], 1) }}%
                                        @else
                                            {{ number_format($stage['value']) }}
                                        @endif
                                    </p>
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ ui_phrase('No funnel data available.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </section>

            <aside class="xl:col-span-4 space-y-3" data-progressive-group>
                @if($canQuotations)
                    <div class="sa-card p-4" data-progressive-item>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Quotation Status Snapshot') }}</h3>
                        <div class="mt-3 space-y-2 text-xs">
                            @forelse(($quotationStatusCounts ?? collect())->sortKeys() as $status => $count)
                                <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-900" data-progressive-item>
                                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ __(\Illuminate\Support\Str::headline((string) $status)) }}</span>
                                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ number_format((int) $count) }}</span>
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ ui_phrase('No quotation status data.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif

                @if($canInquiries)
                    <div class="sa-card p-4" data-progressive-item>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Inquiry Status Distribution') }}</h3>
                        <div class="mt-3 grid grid-cols-1 gap-2 text-xs">
                            @forelse($inquiryByStatus as $status => $total)
                                <div class="app-card px-3 py-2 flex items-center justify-between" data-progressive-item>
                                    <x-status-badge :status="$status" :label="__(ucfirst(str_replace('_', ' ', $status)))" size="xs" />
                                    <b class="text-slate-700 dark:text-slate-200">{{ number_format($total) }}</b>
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ ui_phrase('No inquiry data found.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif

                @if($canInquiries)
                    <div class="sa-card p-4" data-progressive-item>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Action Center: Follow-ups') }}</h3>
                        <div class="mt-3 space-y-2">
                            @forelse($upcomingFollowUps as $followUp)
                                @php
                                    $isOverdue = $followUp->due_date->isPast();
                                @endphp
                                <a href="{{ route('inquiries.show', $followUp->inquiry_id) }}"
                                   data-progressive-item
                                   class="block rounded-lg px-3 py-2 text-xs {{ $isOverdue ? 'bg-rose-50 dark:bg-rose-900/20' : 'bg-slate-50 dark:bg-slate-800/50' }} hover:bg-slate-100 dark:hover:bg-slate-800">
                                    <div class="flex items-center justify-between">
                                        <p class="font-bold text-slate-700 dark:text-slate-200">{{ $followUp->inquiry->inquiry_number ?? '-' }}</p>
                                        @if($isOverdue)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2 py-1 text-[11px] font-semibold text-rose-600 dark:bg-rose-900/50 dark:text-rose-300">
                                                <i class="fa-solid fa-triangle-exclamation"></i>
                                                {{ ui_phrase('Overdue') }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="{{ $isOverdue ? 'text-rose-600 dark:text-rose-300' : 'text-slate-500 dark:text-slate-400' }}">
                                        {{ ui_phrase('Due') }} {{ \App\Support\DateTimeDisplay::date(optional($followUp->due_date)) }}
                                    </p>
                                </a>
                            @empty
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ ui_phrase('No upcoming follow-ups.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </aside>
        </div>

        @if($canInquiries)
            <div class="sa-card p-5" data-progressive-group>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ ui_phrase('Recent Team Inquiries') }}</h2>
                    <a href="{{ route('inquiries.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ ui_phrase('View all') }}</a>
                </div>
                <div class="mt-3 space-y-2">
                    @forelse($recentInquiries as $inquiry)
                        <a href="{{ route('inquiries.show', $inquiry) }}" class="block app-card px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800/50" data-progressive-item>
                            <div class="flex items-center justify-between text-xs">
                                <p class="font-semibold text-slate-700 dark:text-slate-200">{{ $inquiry->inquiry_number }}</p>
                                <x-status-badge :status="$inquiry->status" />
                            </div>
                            <div class="mt-1 flex items-center justify-between text-xs">
                                <span class="text-slate-500 dark:text-slate-400">{{ ui_phrase('Created By') }} {{ ui_user_name($inquiry->creator, ui_phrase('N/A')) }}</span>
                                <span class="text-slate-500 dark:text-slate-400">{{ \App\Support\DateTimeDisplay::date($inquiry->created_at) }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="text-center text-xs text-slate-500 dark:text-slate-400">{{ ui_phrase('No recent inquiries found.') }}</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const cards = document.querySelectorAll('.sa-card');
        cards.forEach((el, idx) => {
            el.classList.add('sa-reveal');
            setTimeout(() => el.classList.add('is-in'), 30 * idx);
        });
    })();
</script>
@endpush

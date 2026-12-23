@extends('layouts.master')

@section('content')
    @section('page_title', ui_phrase('Sales Dashboard'))
    @section('page_subtitle', ui_phrase('Monitor sales team pipeline and follow-ups.'))
    <div class="container">

        <h2 class="mb-4">
            @if ($user->hasRole('Manager'))
                {{ ui_phrase('Sales Team Dashboard') }}
            @else
                {{ ui_phrase('My Dashboard') }}
            @endif
        </h2>

        {{-- Main KPI row --}}
        @if($canBookings || $canInquiries)
            <x-ui.kpi-grid>
                @if($canBookings)
                    <x-ui.metric-card
                        :title="ui_phrase('Monthly Revenue')"
                        :value="(float) ($monthlyRevenue ?? 0)"
                        format="money"
                        icon="fa-solid fa-wallet"
                        tone="emerald" />
                @endif

                @if($canBookings && $canInquiries)
                    <x-ui.metric-card
                        :title="ui_phrase('Conversion Rate')"
                        :value="(float) $conversionRate"
                        format="number"
                        :decimals="2"
                        suffix="%"
                        icon="fa-solid fa-chart-line"
                        tone="indigo" />
                @endif

                @if($canInquiries)
                    <x-ui.metric-card
                        :title="ui_phrase('Pending Follow-up')"
                        :value="$pendingInquiries->count()"
                        format="number"
                        icon="fa-solid fa-calendar-check"
                        tone="amber" />
                @endif
            </x-ui.kpi-grid>

            <hr class="my-4">
        @endif

        {{-- List of inquiries that require follow-up --}}
        @if($canInquiries)
            <div class="row g-3">
                <div class="col-12">
                    <h5>{{ ui_phrase('Pending Inquiries') }}</h5>
                    <div class="card">
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                @forelse ($pendingInquiries as $inquiry)
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>{{ $inquiry->inquiry_number }} - <strong>{{ $inquiry->customer->name }}</strong></span>
                                        <span class="badge bg-primary rounded-pill">{{ ui_phrase((string) $inquiry->status) }}</span>
                                    </li>
                                @empty
                                    <li class="list-group-item">{{ ui_phrase('No pending inquiries. Great job!') }}</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>
@endsection

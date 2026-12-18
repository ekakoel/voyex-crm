@extends('layouts.master')

@section('page_title', ui_phrase('edit page title'))
@section('page_subtitle', ui_phrase('edit page subtitle'))

@section('page_actions')
    @can('update', $booking)
        @if (! in_array((string) $booking->status, ['closed', 'cancelled'], true))
            <button type="button" class="btn-primary" x-on:click="$dispatch('open-modal', 'add-booking-extras')">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>{{ ui_phrase('Booking Extras') }}</span>
            </button>
        @endif
    @endcan

    <a href="{{ route('bookings.show', $booking) }}" class="btn-secondary">
        <i class="fa-solid fa-eye" aria-hidden="true"></i>
        <span>{{ ui_phrase('View Detail') }}</span>
    </a>
    <a href="{{ route('bookings.index') }}" class="btn-ghost" data-page-back-action>
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        <span>{{ ui_phrase('Back') }}</span>
    </a>
@endsection

@section('content')
    <div class="module-page module-page--bookings">
        <div class="app-card-stack">
            @include('modules.bookings.partials._management-actions', ['booking' => $booking])
            @include('modules.bookings.partials._booking-extras-form', [
                'booking' => $booking,
                'serviceCategories' => $serviceCategories,
                'serviceDayOptions' => $serviceDayOptions,
                'currencyCode' => $currencyCode,
                'currencySymbol' => $currencySymbol,
            ])

            <div id="booking-services" class="app-card-stack">
                @include('modules.bookings.partials._services-workspace', [
                    'booking' => $booking,
                    'sourceUpdatedMap' => $sourceUpdatedMap ?? [],
                    'fallbackPolicyRulesMap' => $fallbackPolicyRulesMap ?? [],
                ])
                @include('modules.bookings.partials._additional-charges-workspace', ['booking' => $booking])
            </div>
        </div>
    </div>
@endsection

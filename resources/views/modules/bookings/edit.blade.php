@extends('layouts.master')

@section('page_title', ui_phrase('edit page title'))
@section('page_subtitle', ui_phrase('edit page subtitle'))
@section('page_actions')
    @can('update', $booking)
        @if (! in_array((string) $booking->status, ['closed', 'cancelled'], true))
            <a href="{{ route('bookings.extras.create', $booking) }}" class="btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i><span>{{ ui_phrase('Booking Extras') }}</span></a>
        @endif
    @endcan
    <a href="{{ route('bookings.show', $booking) }}" class="btn-secondary"><i class="fa-solid fa-eye" aria-hidden="true"></i><span>{{ ui_phrase('View Detail') }}</span></a>
    <a href="{{ route('bookings.index') }}" class="btn-ghost" data-page-back-action><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>{{ ui_phrase('Back') }}</span></a>
@endsection

@section('content')
    <div class="space-y-6 module-page module-page--bookings">

        <div class="w-full space-y-6">
                {{-- <div id="booking-information">
                    <x-ui.section-card :title="ui_phrase('Edit Booking')" :description="ui_phrase('Update booking operational details.')">
                        <form method="POST" action="{{ route('bookings.update', $booking) }}">
                            @csrf
                            @method('PUT')
                            @include('modules.bookings._form', [
                                'booking' => $booking,
                                'buttonLabel' => ui_phrase('Update Booking'),
                                'itemsReadonly' => true,
                                'hideItemsSection' => true,
                                'quotationReadonly' => (bool) ($hasOperationalLock ?? false),
                            ])
                        </form>
                    </x-ui.section-card>
                </div> --}}

                {{-- <nav class="module-card flex flex-wrap items-center gap-2 p-4" aria-label="{{ ui_phrase('Booking management sections') }}">
                    <a href="#booking-information" class="btn-outline-sm min-h-[31px]">{{ ui_phrase('Booking Information') }}</a>
                    <a href="#booking-services" class="btn-outline-sm min-h-[31px]">{{ ui_phrase('Services & Operations') }}</a>
                    <a href="#booking-actions" class="btn-outline-sm min-h-[31px]">{{ ui_phrase('Operations & Finance') }}</a>
                </nav> --}}
                @include('modules.bookings.partials._management-actions', ['booking' => $booking])
                <div id="booking-services">
                    @include('modules.bookings.partials._services-workspace', [
                        'booking' => $booking,
                        'sourceUpdatedMap' => $sourceUpdatedMap ?? [],
                        'fallbackPolicyRulesMap' => $fallbackPolicyRulesMap ?? [],
                    ])
                    @include('modules.bookings.partials._additional-charges-workspace', ['booking' => $booking])
                </div>
                {{-- @include('partials._audit-info', ['record' => $booking]) --}}
        </div>
    </div>


@endsection








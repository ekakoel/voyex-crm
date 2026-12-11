@extends('layouts.master')

@section('page_title', ui_phrase('edit page title'))
@section('page_subtitle', ui_phrase('edit page subtitle'))
@section('page_actions')
    <a href="{{ route('bookings.show', $booking) }}" class="btn-secondary">{{ ui_phrase('View Detail') }}</a>
    <a href="{{ route('bookings.index') }}" class="btn-ghost" data-page-back-action>{{ ui_phrase('Back') }}</a>
@endsection

@section('content')
    <div
        class="space-y-6 module-page module-page--bookings"
        data-no-booking-log-text="{{ ui_phrase('No booking log available.') }}"
        x-data="{
            voucher: {
                number: '-',
                item: '-',
                bookingSummary: '-',
                customer: '-',
                tourName: '-',
                qty: '-',
                serviceDate: '-',
                issueDate: '-',
                serviceTime: '-',
                pickup: '-',
                vendorName: '-',
                vendorPhone: '-',
                vendorEmail: '-',
                toLocation: '-',
                toContact: '-',
                confirmation: '-',
                contactedPerson: '-',
                contactChannel: '-',
                contactDetail: '-',
            },
            openVoucherModal(el) {
                const text = (value) => String(value ?? '').trim() || '-';
                const noBookingLogText = text(this.$el.dataset.noBookingLogText);
                this.voucher.number = text(el.dataset.voucherNumber);
                this.voucher.item = text(el.dataset.voucherItem);
                const bookingSummary = text(el.dataset.bookingSummary);
                const bookingAt = text(el.dataset.bookingAt);
                const bookingChannel = text(el.dataset.bookingChannel);
                const bookingContacted = text(el.dataset.bookingContacted);
                this.voucher.bookingSummary = bookingSummary !== '-' ? bookingSummary : `${bookingAt} | ${bookingChannel} | ${bookingContacted}`;
                this.voucher.customer = text(el.dataset.voucherCustomer);
                this.voucher.tourName = text(el.dataset.voucherTourName);
                this.voucher.qty = text(el.dataset.voucherQty);
                this.voucher.serviceDate = text(el.dataset.voucherServiceDate);
                this.voucher.issueDate = text(el.dataset.voucherIssueDate);
                this.voucher.serviceTime = text(el.dataset.voucherServiceTime);
                this.voucher.pickup = text(el.dataset.voucherPickup);
                this.voucher.vendorName = text(el.dataset.voucherVendorName);
                this.voucher.vendorPhone = text(el.dataset.voucherVendorPhone);
                this.voucher.vendorEmail = text(el.dataset.voucherVendorEmail);
                this.voucher.toLocation = text(el.dataset.voucherToLocation);
                this.voucher.toContact = text(el.dataset.voucherToContact);
                this.voucher.confirmation = text(el.dataset.voucherConfirmation);
                this.voucher.contactedPerson = bookingContacted;
                this.voucher.contactChannel = bookingChannel;
                this.voucher.contactDetail = text(el.dataset.bookingContactDetail);
                const bookingSummaryEl = document.getElementById('voucher-booking-summary-edit');
                if (bookingSummaryEl) {
                    bookingSummaryEl.textContent = this.voucher.bookingSummary !== '-' ? this.voucher.bookingSummary : noBookingLogText;
                }
                this.$dispatch('open-modal', 'booking-voucher-modal-edit');
            }
        }"
    >

        <div class="w-full space-y-6">
                <div id="booking-information">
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
                </div>

                <nav class="module-card flex flex-wrap items-center gap-2 p-4" aria-label="{{ ui_phrase('Booking management sections') }}">
                    <a href="#booking-information" class="btn-outline-sm min-h-[31px]">{{ ui_phrase('Booking Information') }}</a>
                    <a href="#booking-services" class="btn-outline-sm min-h-[31px]">{{ ui_phrase('Services & Operations') }}</a>
                    <a href="#booking-actions" class="btn-outline-sm min-h-[31px]">{{ ui_phrase('Operations & Finance') }}</a>
                </nav>
                <div id="booking-services">
                    @include('modules.bookings.partials._services-workspace', [
                        'booking' => $booking,
                        'sourceUpdatedMap' => $sourceUpdatedMap ?? [],
                        'fallbackPolicyRulesMap' => $fallbackPolicyRulesMap ?? [],
                    ])
                    @include('modules.bookings.partials._additional-charges-workspace', ['booking' => $booking])
                    @include('modules.bookings.partials._dispatch-workspace', [
                        'booking' => $booking,
                        'issueAssignees' => $issueAssignees ?? collect(),
                    ])
                </div>
                @include('modules.bookings.partials._management-actions', ['booking' => $booking])
                @include('partials._audit-info', ['record' => $booking])
        </div>
    </div>

    <x-modal name="booking-voucher-modal-edit" focusable maxWidth="4xl">
        <div class="max-h-[85vh] overflow-y-auto p-4 sm:p-5">
            <div class="overflow-hidden rounded-lg border border-gray-900 bg-white text-gray-900 shadow-sm">
                <div class="border-b border-gray-900 px-3 py-2 text-xs">
                    <p id="voucher-booking-summary-edit">{{ ui_phrase('No booking log available.') }}</p>
                </div>
                <div class="grid grid-cols-12 border-b border-gray-900">
                    <div class="col-span-5 border-r border-gray-900 p-3">
                        <p class="text-base font-bold">{{ $companyName }}</p>
                        <p class="text-xs">{{ $companyAddress !== '' ? $companyAddress : '-' }}</p>
                        <p class="text-xs">{{ ui_phrase('E-mail') }} : {{ $companyEmail !== '' ? $companyEmail : '-' }}</p>
                    </div>
                    <div class="col-span-7 p-3">
                        <p class="text-2xl font-bold leading-none text-center">{{ ui_phrase('Voucher') }}</p>
                        <div class="mt-3 grid grid-cols-[70px,1fr] gap-y-1 text-sm">
                            <p class="font-semibold">{{ ui_phrase('TO') }} :</p>
                            <div>
                                <p class="font-semibold" x-text="voucher.vendorName">-</p>
                                <p class="text-xs" x-show="voucher.vendorPhone !== '-'" x-text="voucher.vendorPhone"></p>
                                <p class="text-xs" x-show="voucher.vendorEmail !== '-'" x-text="voucher.vendorEmail"></p>
                                <p class="text-xs" x-show="voucher.toLocation !== '-'" x-text="voucher.toLocation"></p>
                                <p class="text-xs" x-show="voucher.toContact !== '-'" x-text="voucher.toContact"></p>
                            </div>
                            <p class="font-semibold">{{ ui_phrase('No') }} :</p>
                            <p class="font-bold" x-text="voucher.number">-</p>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-12 border-b border-gray-900 text-sm">
                    <div class="col-span-5 border-r border-gray-900 p-2">
                        <p class="font-semibold">{{ ui_phrase('Tour / Name') }} :</p>
                        <p x-text="voucher.tourName">-</p>
                        <p class="mt-2 text-xs"><span class="font-semibold">{{ ui_phrase('Customer Name') }}:</span> <span x-text="voucher.customer">-</span></p>
                    </div>
                    <div class="col-span-4 border-r border-gray-900 p-2">
                        <p class="font-semibold">{{ ui_phrase('Total Pax') }} :</p>
                        <p x-text="voucher.qty">-</p>
                    </div>
                    <div class="col-span-3 p-2">
                        <p class="font-semibold">{{ ui_phrase('Issuing Date') }} :</p>
                        <p x-text="voucher.issueDate">-</p>
                    </div>
                </div>
                <div class="grid grid-cols-12 border-b border-gray-900 text-sm">
                    <div class="col-span-9 border-r border-gray-900 p-3">
                        <p class="font-semibold">{{ ui_phrase('Please provide bearer of this voucher with services as below:') }}</p>
                        <p class="mt-2">{{ ui_phrase('Date') }} : <span x-text="voucher.serviceDate">-</span></p>
                        <p class="mt-1" x-show="voucher.serviceTime !== '-'">{{ ui_phrase('Time') }} : <span x-text="voucher.serviceTime"></span></p>
                        <p class="mt-1" x-text="voucher.item">-</p>
                        <p class="mt-1" x-show="voucher.pickup !== '-'">{{ ui_phrase('Pickup Location') }} : <span x-text="voucher.pickup"></span></p>
                        <p class="mt-1">{{ ui_phrase('Confirmation No') }} : <span x-text="voucher.confirmation">-</span></p>
                        <p class="mt-4">{{ ui_phrase("All other services not specified above are not for client's account") }}</p>
                    </div>
                    <div class="col-span-3 p-3">
                        <p class="font-semibold">{{ ui_phrase('Official Stamp') }}</p>
                        @if (is_file(public_path('assets/images/stempel_bali_kami.png')))
                            <img src="{{ asset('assets/images/stempel_bali_kami.png') }}" alt="Official Stamp" class="mt-2 h-auto w-28 object-contain">
                        @else
                            <p class="mt-3 text-xs">{{ ui_phrase('Stamp image not found') }}</p>
                        @endif
                        <p class="mt-3 font-semibold">{{ ui_phrase('Authorized Signature') }}</p>
                        <div class="mt-8 border-b border-gray-700"></div>
                    </div>
                </div>
                <div class="grid grid-cols-12 text-sm">
                    <div class="col-span-5 border-r border-gray-900 p-3">
                        <p class="font-semibold">{{ ui_phrase('Final service to be rendered as') }} :</p>
                        <p class="mt-4">{{ ui_phrase('Confirmed By') }} : <span x-text="voucher.contactedPerson">-</span></p>
                        <p class="mt-1">{{ ui_phrase('Contact Channel') }} : <span x-text="voucher.contactChannel">-</span></p>
                        <p class="mt-1">{{ ui_phrase('Contact Detail') }} : <span x-text="voucher.contactDetail">-</span></p>
                    </div>
                    <div class="col-span-4 border-r border-gray-900 p-3"><p class="font-semibold">{{ ui_phrase('Tour Guide') }}:</p></div>
                    <div class="col-span-3 p-3"><p class="font-semibold">{{ ui_phrase('Remarks') }}</p></div>
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-700">{{ ui_phrase('This voucher not valid unless officially signed & stamp. Please attach original voucher for billing.') }}</p>
            <div class="mt-3 flex justify-end">
                <button type="button" class="btn-ghost min-h-[31px] px-3 py-1.5 text-xs" x-on:click.prevent="$dispatch('close-modal', 'booking-voucher-modal-edit')">{{ ui_phrase('Close') }}</button>
            </div>
        </div>
    </x-modal>
@endsection








<div id="booking-actions" class="space-y-5">
    @php
        $bookingCurrencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
        $bookingExchangeRate = $bookingCurrencyCode === 'IDR' ? 1.0 : \App\Support\Currency::snapshotRate($bookingCurrencyCode, $booking->quotation?->exchange_rate_to_idr);
        $managementStatus = \App\Support\Workflow\BookingWorkflow::normalizeStatus((string) ($booking->status ?? ''));
        $managementRawStatus = (string) ($booking->status ?? '');
        $managementIsLocked = $booking->isLockedForChanges();
        $canManageBooking = (bool) (auth()->user()?->can('update', $booking) ?? false);
        $proformaInvoice = $booking->invoices->firstWhere('invoice_type', 'proforma');
        $proformaCanBeUpdated = ! $proformaInvoice || $proformaInvoice->isEditable();
        $proformaOperationalItems = $booking->items
            ->reject(fn ($item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
            ->reject(fn ($item) => in_array((string) ($item->status ?? ''), ['cancelled', 'not_used'], true));
        $proformaItemsReady = $proformaOperationalItems->isNotEmpty() && $proformaOperationalItems->every(fn ($item) => in_array((string) ($item->status ?? ''), ['booked', 'used'], true)
            && in_array((string) ($item->voucher?->status ?? ''), [
                'generated', 'sent_to_vendor', 'confirmed_by_vendor', 'reissued', 'used',
            ], true));
        $finalServices = $booking->items
            ->reject(fn ($item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
            ->reject(fn ($item) => in_array((string) ($item->status ?? ''), ['cancelled', 'not_used'], true));
        $finalServicesReady = $finalServices->isNotEmpty() && $finalServices->every(fn ($item) => in_array((string) ($item->status ?? ''), ['booked', 'used'], true)
            && in_array((string) ($item->voucher?->status ?? ''), [
                'generated', 'sent_to_vendor', 'confirmed_by_vendor', 'reissued', 'used',
            ], true));
        $finalInvoice = $booking->invoices->firstWhere('invoice_type', 'final');
    @endphp
    <section class="app-card overflow-hidden">
        <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Booking Lifecycle & Operations') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Manage operational progress and booking lifecycle actions from this workspace.') }}</p>
        </header>
        <footer class="flex flex-wrap gap-2 p-4">
            @can('bookings.operation.prepare')
                @if ($canManageBooking && ! $managementIsLocked && in_array($managementStatus, ['created', 'ready_to_operate'], true) && $managementRawStatus !== 'ready_to_operate')
                    <form method="POST" action="{{ route('bookings.operation.ready', $booking) }}">@csrf<button type="submit" class="btn-secondary">{{ ui_phrase('Mark Ready to Operate') }}</button></form>
                @endif
            @endcan
            @can('bookings.operation.start')
                @if ($canManageBooking && ! $managementIsLocked && (string) ($booking->status ?? '') === 'ready_to_operate')
                    <form method="POST" action="{{ route('bookings.operation.start', $booking) }}">@csrf<button type="submit" class="btn-secondary">{{ ui_phrase('Start Operation') }}</button></form>
                @endif
            @endcan
            @can('bookings.operation.complete')
                @if ($canManageBooking && ! $managementIsLocked && $managementRawStatus === 'in_operation')
                    <form method="POST" action="{{ route('bookings.operation.complete', $booking) }}">@csrf<button type="submit" class="btn-secondary">{{ ui_phrase('Complete Service') }}</button></form>
                @endif
            @endcan
            @can('booking_settlements.view')
                @if (! $booking->isCancelled())
                    <a href="{{ route('bookings.settlement.show', $booking) }}" class="btn-secondary">{{ ui_phrase('Settlement Review') }}</a>
                @endif
            @endcan
            @can('module.bookings.update')
                @if ($canManageBooking && in_array($managementRawStatus, ['service_completed', 'reconciliation'], true) && ! $managementIsLocked)
                    <a href="{{ route('bookings.reconciliation.show', $booking) }}" class="btn-secondary">{{ ui_phrase('Reconciliation') }}</a>
                @endif
            @endcan
            @can('booking_settlements.close_booking')
                @if ($canManageBooking && (string) ($booking->settlement?->status ?? '') === 'settled' && ! $managementIsLocked)
                    <form method="POST" action="{{ route('bookings.settlement.close', $booking) }}">@csrf<button type="submit" class="btn-danger">{{ ui_phrase('Close Booking') }}</button></form>
                @endif
            @endcan
        </footer>
    </section>

    <section class="app-card overflow-hidden">
        <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Finance & Reconciliation Actions') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Invoice, payment, adjustment, and settlement follow-up.') }}</p>
        </header>
        <div class="space-y-4 p-4">
        <footer class="flex flex-wrap gap-2">
            @can('module.bookings.update')
                @if ($canManageBooking && ! $managementIsLocked && $proformaItemsReady && $proformaCanBeUpdated)
                    <form method="POST" action="{{ route('bookings.invoices.proforma', $booking) }}">@csrf<button type="submit" class="btn-secondary">{{ ui_phrase('Generate Proforma') }}</button></form>
                @endif
                @if ($canManageBooking && ! $managementIsLocked && $finalServicesReady && (! $finalInvoice || in_array((string) $finalInvoice->status, ['draft', 'void', 'cancelled'], true)))
                    <form method="POST" action="{{ route('bookings.invoices.final', $booking) }}">@csrf<button type="submit" class="btn-primary">{{ ui_phrase('Generate Final Invoice') }}</button></form>
                @endif
            @endcan
            @can('booking_adjustments.view')
                <a href="{{ route('bookings.adjustments.index', $booking) }}" class="btn-ghost">{{ ui_phrase('View Adjustments') }}</a>
            @endcan
        </footer>
        @if ($booking->invoices->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="app-table w-full text-sm">
                    <thead class="table-header"><tr><th class="px-3 py-2 text-left">{{ ui_phrase('Invoice') }}</th><th class="px-3 py-2 text-left">{{ ui_phrase('Type') }}</th><th class="px-3 py-2 text-left">{{ ui_phrase('Status') }}</th><th class="px-3 py-2 text-right">{{ ui_phrase('Balance') }}</th><th class="px-3 py-2 text-right">{{ ui_phrase('Actions') }}</th></tr></thead>
                    <tbody>
                        @foreach ($booking->invoices as $bookingInvoice)
                            <tr>
                                <td class="px-3 py-2">{{ $bookingInvoice->invoice_number }}</td>
                                <td class="px-3 py-2"><x-ui.status-badge :status="(string) ($bookingInvoice->invoice_type ?? 'proforma')" size="xs" /></td>
                                <td class="px-3 py-2"><x-ui.status-badge :status="(string) ($bookingInvoice->status ?? 'draft')" size="xs" /></td>
                                <td class="px-3 py-2 text-right"><x-ui.money :amount="(float) ($bookingInvoice->balance_amount ?? 0)" currency="IDR"  :target-currency="$bookingCurrencyCode" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="$bookingExchangeRate" /></td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                    <a href="{{ route('invoices.show', $bookingInvoice) }}" class="btn-outline-sm">{{ ui_phrase('View Invoice') }}</a>
                                    @can('payments.create')
                                        @if ($bookingInvoice->canReceivePayment())
                                            <a href="{{ route('payments.create', ['invoice_id' => $bookingInvoice->id]) }}" class="btn-outline-sm">{{ ui_phrase('Record Payment') }}</a>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-gray-500">{{ ui_phrase('No invoices have been generated for this booking yet.') }}</p>
        @endif
        </div>
    </section>
</div>

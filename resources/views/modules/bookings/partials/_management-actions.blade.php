<div id="booking-actions" class="space-y-5">
    @php
        $managementStatus = \App\Support\Workflow\BookingWorkflow::normalizeStatus((string) ($booking->status ?? ''));
        $managementRawStatus = (string) ($booking->status ?? '');
        $managementIsLocked = $booking->isLockedForChanges();
        $canManageBooking = (bool) (auth()->user()?->can('update', $booking) ?? false);
        $paymentSatisfied = (bool) ($lifecycle['payment_satisfied'] ?? false);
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
        $finalInvoiceStageReady = in_array($managementStatus, ['reconciliation', 'invoiced'], true);
        $proformaStageReady = ! in_array($managementStatus, ['reconciliation', 'invoiced', 'completed_settled'], true);
        $currentUser = auth()->user();
        $hasLifecycleActions = (bool) (
($canManageBooking && ! $managementIsLocked && (
                ($currentUser?->can('bookings.operation.prepare') && in_array($managementStatus, ['created', 'ready_to_operate'], true) && $managementRawStatus !== 'ready_to_operate' && $paymentSatisfied)
                || ($currentUser?->can('bookings.operation.start') && $managementRawStatus === 'ready_to_operate')
                || ($currentUser?->can('bookings.operation.complete') && $managementRawStatus === 'in_operation')
                || ($currentUser?->can('module.bookings.update') && in_array($managementRawStatus, ['service_completed', 'reconciliation'], true))
            ))
        );
        $canGenerateProforma = (bool) (
            $currentUser?->can('module.bookings.update')
            && $canManageBooking
            && ! $managementIsLocked
            && $proformaStageReady
            && $proformaItemsReady
            && $proformaCanBeUpdated
        );
        $canGenerateFinalInvoice = (bool) (
            $currentUser?->can('module.bookings.update')
            && $canManageBooking
            && ! $managementIsLocked
            && $finalInvoiceStageReady
            && $finalServicesReady
            && (! $finalInvoice || in_array((string) $finalInvoice->status, ['draft', 'void', 'cancelled'], true))
        );
        $hasAdjustmentRecords = (bool) (
            $currentUser?->can('booking_adjustments.view')
            && $booking->adjustments->isNotEmpty()
        );
        $hasFinanceActions = $hasAdjustmentRecords || $canGenerateProforma || $canGenerateFinalInvoice;
    @endphp
    @if ($hasLifecycleActions)
        <section class="app-card overflow-hidden">
        <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Booking Lifecycle & Operations') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Manage operational progress and booking lifecycle actions from this workspace.') }}</p>
        </header>
        <footer class="flex flex-wrap gap-2 p-4">
            @can('bookings.operation.prepare')
                @if ($canManageBooking && ! $managementIsLocked && in_array($managementStatus, ['created', 'ready_to_operate'], true) && $managementRawStatus !== 'ready_to_operate' && $paymentSatisfied)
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
            @can('module.bookings.update')
                @if ($canManageBooking && in_array($managementRawStatus, ['service_completed', 'reconciliation'], true) && ! $managementIsLocked)
                    <a href="{{ route('bookings.reconciliation.show', $booking) }}" class="btn-secondary">{{ ui_phrase('Reconciliation') }}</a>
                @endif
            @endcan

        </footer>
        </section>
    @endif

    @if ($hasFinanceActions)
        <section class="app-card overflow-hidden">
        <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Finance & Reconciliation Actions') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Invoice, payment, adjustment, and settlement follow-up.') }}</p>
        </header>
        @if ($hasAdjustmentRecords)
            <div class="p-4">
                @include('modules.bookings.partials._adjustments-table', ['booking' => $booking])
            </div>
        @endif
        @if ($canGenerateProforma || $canGenerateFinalInvoice)
            <footer class="flex flex-wrap gap-2 border-t border-gray-200 p-4 dark:border-gray-700">
                @if ($canGenerateProforma)
                    <form method="POST" action="{{ route('bookings.invoices.proforma', $booking) }}">@csrf<button type="submit" class="btn-secondary">{{ ui_phrase('Generate Proforma') }}</button></form>
                @endif
                @if ($canGenerateFinalInvoice)
                    <form method="POST" action="{{ route('bookings.invoices.final', $booking) }}">@csrf<button type="submit" class="btn-primary">{{ ui_phrase('Generate Final Invoice') }}</button></form>
                @endif
            </footer>
        @endif
        </section>
    @endif
</div>

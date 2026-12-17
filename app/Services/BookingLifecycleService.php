<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingItemVoucher;
use App\Models\Invoice;
use App\Models\ActivityLog;
use App\Support\Workflow\BookingWorkflow;

class BookingLifecycleService
{
    private const RESOLVED_ITEM_STATUSES = [
        BookingItem::STATUS_USED,
        BookingItem::STATUS_NOT_USED,
        BookingItem::STATUS_CANCELLED,
    ];

    private const BOOKED_ITEM_STATUSES = [
        BookingItem::STATUS_BOOKED,
        BookingItem::STATUS_USED,
        BookingItem::STATUS_NOT_USED,
    ];

    /**
     * Aggregate operational state used by the booking detail screen.
     */
    public function snapshot(Booking $booking): array
    {
        $booking->loadMissing(['items.voucher', 'items.quotationItem', 'items.latestBookingLog', 'invoices.payments', 'settlement']);

        $rawStatus = (string) ($booking->status ?? '');
        $status = BookingWorkflow::normalizeStatus($rawStatus);
        $items = ($booking->items ?? collect())
            ->reject(fn (BookingItem $item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
            ->values();
        $invoices = $booking->invoices ?? collect();

        $totalItems = $items->count();
        $activeItems = $items->filter(fn (BookingItem $item) => (string) $item->status !== BookingItem::STATUS_CANCELLED);
        $unbookedCount = $activeItems
            ->filter(fn (BookingItem $item) => ! in_array((string) $item->status, self::BOOKED_ITEM_STATUSES, true))
            ->count();
        $voucherMissingCount = $activeItems
            ->filter(fn (BookingItem $item) => (string) $item->status === BookingItem::STATUS_BOOKED
                && ! $item->voucher)
            ->count();
        $unresolvedCount = $activeItems
            ->filter(fn (BookingItem $item) => ! in_array((string) $item->status, self::RESOLVED_ITEM_STATUSES, true))
            ->count();
        $hasProforma = $invoices->contains(fn ($invoice) => (string) ($invoice->invoice_type ?? '') === 'proforma'
            && ! in_array((string) $invoice->status, ['void', 'cancelled'], true));
        $hasFinalInvoice = $invoices->contains(fn ($invoice) => (string) ($invoice->invoice_type ?? '') === 'final'
            && ! in_array((string) $invoice->status, ['void', 'cancelled'], true));
        $proformaInvoice = $invoices->first(fn ($invoice) => (string) ($invoice->invoice_type ?? '') === 'proforma'
            && ! in_array((string) $invoice->status, ['void', 'cancelled'], true));
        $paymentSatisfied = $this->isPaymentSatisfied($booking);
        $quotation = $booking->quotation;
        $inquiry = $quotation?->inquiry;

        $allItemsReady = $this->allItemsReady($items);
        $allItemsResolved = $this->allItemsResolved($items);

        $counts = [
            'items' => $totalItems,
            'active_items' => $activeItems->count(),
            'unbooked' => $unbookedCount,
            'voucher_missing' => $voucherMissingCount,
            'unresolved' => $unresolvedCount,
        ];

        $blockers = $this->buildBlockers($booking, $status, $counts, [
            'has_proforma' => $hasProforma,
            'payment_satisfied' => $paymentSatisfied,
            'has_final_invoice' => $hasFinalInvoice,
        ]);

        if (! $quotation || ! in_array((string) $quotation->status, ['approved', 'converted_to_booking', 'booking_created', 'booking_in_progress', 'in_operation', 'finalized', 'completed'], true)) {
            $this->pushBlocker($blockers, 'quotation_invalid', 'Quotation missing or not eligible for closure', 1, null, null);
        }
        if ($quotation && (! $inquiry || ! in_array((string) $inquiry->status, ['accepted', 'converted_to_booking', 'completed'], true))) {
            $this->pushBlocker($blockers, 'inquiry_invalid', 'Linked inquiry missing or not eligible for closure', 1, null, null);
        }

        return [
            'status' => $status,
            'raw_status' => $rawStatus,
            'stage' => BookingWorkflow::stageForStatus($rawStatus),
            'stage_label' => BookingWorkflow::stageLabels()[BookingWorkflow::stageForStatus($rawStatus)] ?? '',
            'is_final' => in_array($rawStatus, [BookingWorkflow::STATUS_CLOSED, BookingWorkflow::STATUS_CANCELLED], true),
            'counts' => $counts,
            'payment_satisfied' => $paymentSatisfied,
            'has_proforma' => $hasProforma,
            'has_final_invoice' => $hasFinalInvoice,
            'quotation' => $quotation,
            'inquiry' => $inquiry,
            'all_items_ready' => $allItemsReady,
            'all_items_resolved' => $allItemsResolved,
            'next_action' => $this->resolveNextAction($booking, $rawStatus, $status, $counts, [
                'has_proforma' => $hasProforma,
                'has_final_invoice' => $hasFinalInvoice,
                'payment_satisfied' => $paymentSatisfied,
                'proforma_invoice' => $proformaInvoice,
            ]),
            'blockers' => $blockers,
            'steps' => BookingWorkflow::stepperSteps(),
            'timeline' => $this->timeline($booking),
        ];
    }

    /**
     * Advance the booking automatically when every operational gate is met.
     * Returns the new status when a transition happened.
     */
    public function advanceIfReady(Booking $booking, ?string $trigger = null): ?string
    {
        $booking->refresh();
        $booking->loadMissing(['items.voucher', 'items.latestBookingLog', 'invoices.payments']);

        $rawStatus = (string) ($booking->status ?? '');
        if (in_array($rawStatus, [BookingWorkflow::STATUS_CLOSED, BookingWorkflow::STATUS_CANCELLED], true)) {
            return null;
        }

        $status = BookingWorkflow::normalizeStatus($rawStatus);
        $items = $booking->items ?? collect();
        $newStatus = null;

        if ($status === BookingWorkflow::STATUS_CREATED || $status === BookingWorkflow::STATUS_READY_TO_OPERATE) {
            if ($rawStatus !== BookingWorkflow::STATUS_READY_TO_OPERATE
                && $this->allItemsReady($items)
                && $this->isPaymentSatisfied($booking)) {
                $newStatus = BookingWorkflow::STATUS_READY_TO_OPERATE;
            }
        } elseif (in_array($status, [BookingWorkflow::STATUS_SERVICE_COMPLETED, BookingWorkflow::STATUS_RECONCILIATION], true)) {
            if ($this->allItemsResolved($items)) {
                $newStatus = $this->hasFinalInvoice($booking)
                    ? BookingWorkflow::STATUS_INVOICED
                    : BookingWorkflow::STATUS_RECONCILIATION;
            }
        } elseif ($status === BookingWorkflow::STATUS_INVOICED) {
            if ($rawStatus !== BookingWorkflow::STATUS_INVOICED) {
                $newStatus = BookingWorkflow::STATUS_INVOICED;
            }
        }

        if ($newStatus === null || $newStatus === $rawStatus) {
            return null;
        }

        $booking->update(['status' => $newStatus]);
        $booking->logActivity('booking.auto_advanced', $booking, [
            'from_status' => $rawStatus,
            'to_status' => $newStatus,
            'trigger' => $trigger,
        ]);

        return $newStatus;
    }

    public function isPaymentSatisfied(Booking $booking): bool
    {
        $booking->loadMissing('invoices.payments');
        $invoices = $booking->invoices ?? collect();
        if ($invoices->isEmpty()) {
            return false;
        }

        foreach ($invoices as $invoice) {
            if ((float) ($invoice->paid_amount ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Merged history from booking activities, item booking logs and vouchers.
     */
    public function timeline(Booking $booking, int $limit = 20): array
    {
        $booking->loadMissing([
            'quotation',
            'activities.user',
            'invoices.payments.creator',
            'invoices.payments.confirmer',
            'invoices.payments.rejector',
            'items.latestBookingLog.creator',
            'items.voucher',
        ]);

        $entries = [];

        foreach ($booking->activities ?? collect() as $activity) {
            $entries[] = [
                'type' => 'activity',
                'title' => $this->activityTitle((string) ($activity->action ?? '')),
                'description' => $this->activityDescription($activity),
                'actor' => (string) ($activity->user?->name ?? ''),
                'at' => $activity->created_at,
            ];
        }

        $invoiceIds = ($booking->invoices ?? collect())->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($invoiceIds !== []) {
            $paymentLogs = ActivityLog::query()
                ->with('user:id,name')
                ->where('module', 'Invoice')
                ->whereIn('action', [
                    'payment.created',
                    'payment.confirmed',
                    'payment.rejected',
                    'payment.cancelled',
                ])
                ->whereIn('subject_id', $invoiceIds)
                ->latest('id')
                ->get();

            foreach ($paymentLogs as $paymentLog) {
                $properties = (array) ($paymentLog->properties ?? []);
                $paymentId = (int) ($properties['payment_id'] ?? 0);
                $invoice = ($booking->invoices ?? collect())->firstWhere('id', (int) $paymentLog->subject_id);
                $payment = $invoice?->payments?->firstWhere('id', $paymentId);
                $paymentNumber = trim((string) ($properties['payment_number'] ?? $payment?->payment_number ?? ''));
                $currencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')) ?: 'IDR';
                $currencySymbol = \App\Support\Currency::symbol($currencyCode, $booking->quotation?->currency_symbol);
                $quotationRate = \App\Support\Currency::snapshotRate($currencyCode, $booking->quotation?->exchange_rate_to_idr);
                $amount = '';
                if ($payment) {
                    $paymentStorageCurrency = strtoupper((string) ($payment->currency_code ?? 'IDR')) ?: 'IDR';
                    $paymentStorageRate = $payment->exchange_rate_to_idr;
                    if (($paymentStorageRate === null || (float) $paymentStorageRate <= 0)
                        && $paymentStorageCurrency === $currencyCode) {
                        $paymentStorageRate = $booking->quotation?->exchange_rate_to_idr;
                    }
                    $paymentStorageRate = \App\Support\Currency::snapshotRate($paymentStorageCurrency, $paymentStorageRate);
                    $paymentAmountIdr = $payment->amount_idr !== null
                        ? (float) $payment->amount_idr
                        : (float) ($payment->amount ?? 0) * $paymentStorageRate;
                    $amount = \App\Support\Currency::formatValue($paymentAmountIdr / $quotationRate, $currencyCode, $currencySymbol).' '.$currencyCode;
                }
                $descriptions = array_filter([
                    $invoice?->invoice_number ? ui_phrase('Invoice').' '.$invoice->invoice_number : null,
                    $paymentNumber !== '' ? ui_phrase('Payment').' '.$paymentNumber : null,
                    $amount !== '' ? $amount : null,
                ]);

                $entries[] = [
                    'type' => 'payment',
                    'title' => $this->activityTitle((string) $paymentLog->action),
                    'description' => implode(' · ', $descriptions),
                    'actor' => (string) ($paymentLog->user?->name ?? ''),
                    'at' => $paymentLog->created_at,
                ];
            }
        }

        foreach ($booking->items ?? collect() as $item) {
            $log = $item->latestBookingLog;
            if ($log) {
                $entries[] = [
                    'type' => 'booking',
                    'title' => 'Service booked',
                    'description' => trim((string) ($item->description ?? '')),
                    'actor' => (string) ($log->creator?->name ?? ''),
                    'at' => $log->booked_at,
                ];
            }

            if ($item->voucher) {
                $entries[] = [
                    'type' => 'voucher',
                    'title' => 'Voucher '.$item->voucher->voucher_number,
                    'description' => trim((string) ($item->description ?? '')),
                    'actor' => '',
                    'at' => $item->voucher->issued_at ?? $item->voucher->created_at,
                ];
            }
        }

        return collect($entries)
            ->filter(fn (array $entry) => $entry['at'] !== null)
            ->sortByDesc(fn (array $entry) => $entry['at'])
            ->take($limit)
            ->values()
            ->all();
    }

    private function buildBlockers(Booking $booking, string $status, array $counts, array $flags): array
    {
        $blockers = [];

        if ($status === BookingWorkflow::STATUS_CREATED) {
            $this->pushBlocker($blockers, 'items_unbooked', 'Unbooked services', $counts['unbooked'], 'bookings.edit', $booking);
            $this->pushBlocker($blockers, 'vouchers_missing', 'Vouchers not generated', $counts['voucher_missing'], 'bookings.edit', $booking);
            if (! $flags['has_proforma']) {
                $this->pushBlocker($blockers, 'proforma_missing', 'Proforma invoice not generated', 1, null, null);
            }
            if (! $flags['payment_satisfied']) {
                $this->pushBlocker($blockers, 'payment_required', 'Payment not yet confirmed', 1, null, null);
            }
        }

        if ($status === BookingWorkflow::STATUS_RECONCILIATION || $status === BookingWorkflow::STATUS_SERVICE_COMPLETED) {
            $this->pushBlocker($blockers, 'items_unresolved', 'Services awaiting reconciliation', $counts['unresolved'], 'bookings.reconciliation.show', $booking);
            if (! $flags['has_final_invoice']) {
                $this->pushBlocker($blockers, 'final_invoice_missing', 'Final invoice not generated', 1, null, null);
            }
        }

        if ($status === BookingWorkflow::STATUS_INVOICED && ! $flags['payment_satisfied']) {
            $this->pushBlocker($blockers, 'outstanding_payment', 'Outstanding payment', 1, 'bookings.settlement.show', $booking);
        }

        return $blockers;
    }

    private function pushBlocker(array &$blockers, string $key, string $label, int $count, ?string $routeName, ?Booking $booking): void
    {
        if ($count <= 0) {
            return;
        }

        $blockers[] = [
            'key' => $key,
            'label' => ui_phrase($label),
            'count' => $count,
            'url' => $routeName && $booking ? route($routeName, $booking) : null,
        ];
    }

    private function resolveNextAction(Booking $booking, string $rawStatus, string $status, array $counts, array $flags): ?array
    {
        if (in_array($rawStatus, [BookingWorkflow::STATUS_CLOSED, BookingWorkflow::STATUS_CANCELLED], true)) {
            return null;
        }

        if ($status === BookingWorkflow::STATUS_CREATED) {
            if (($counts['items'] ?? 0) === 0) {
                return $this->action('sync_items', 'Add services from quotation', 'This booking has no service items yet.', route('bookings.edit', $booking), 'GET', 'module.bookings.update');
            }
            if ($counts['unbooked'] > 0) {
                return $this->action('book_items', 'Book remaining services', $counts['unbooked'].' service item(s) still need a booking record.', route('bookings.edit', $booking), 'GET', 'module.bookings.update');
            }
            if ($counts['voucher_missing'] > 0) {
                return $this->action('prepare_vouchers', 'Complete voucher preparation', $counts['voucher_missing'].' booked item(s) have no voucher yet.', route('bookings.edit', $booking), 'GET', 'module.bookings.update');
            }
            if (! $flags['has_proforma']) {
                return $this->action('generate_proforma', 'Generate proforma invoice', 'Proforma invoice is required before payment can be recorded.', route('bookings.invoices.proforma', $booking), 'POST', 'module.bookings.update');
            }
            if (! $flags['payment_satisfied']) {
                $invoice = $flags['proforma_invoice'] ?? null;

                return $this->action(
                    'record_payment',
                    'Record or confirm payment',
                    'A confirmed payment is required before the booking can operate.',
                    $invoice ? route('invoices.show', $invoice) : route('invoices.index'),
                    'GET',
                    'payments.create'
                );
            }

            return $this->action('mark_ready', 'Mark ready to operate', 'All services, vouchers and payment gates are satisfied.', route('bookings.operation.ready', $booking), 'POST', 'bookings.operation.prepare');
        }

        if ($status === BookingWorkflow::STATUS_READY_TO_OPERATE) {
            if ($rawStatus !== BookingWorkflow::STATUS_READY_TO_OPERATE) {
                if (! $flags['payment_satisfied']) {
                    $invoice = $flags['proforma_invoice'] ?? null;

                    return $this->action(
                        'record_payment',
                        'Record or confirm payment',
                        'A confirmed payment is required before the booking can operate.',
                        $invoice ? route('invoices.show', $invoice) : route('invoices.index'),
                        'GET',
                        'payments.create'
                    );
                }

                return $this->action('mark_ready', 'Mark ready to operate', 'Payment is satisfied. Confirm the booking is ready for operations.', route('bookings.operation.ready', $booking), 'POST', 'bookings.operation.prepare');
            }

            return $this->action('start_operation', 'Start operation', 'The booking is ready for field operations.', route('bookings.operation.start', $booking), 'POST', 'bookings.operation.start');
        }

        if ($status === BookingWorkflow::STATUS_IN_OPERATION) {
            return $this->action('complete_service', 'Complete service', 'Mark the service complete once all trips are delivered.', route('bookings.operation.complete', $booking), 'POST', 'bookings.operation.complete');
        }

        if (in_array($status, [BookingWorkflow::STATUS_SERVICE_COMPLETED, BookingWorkflow::STATUS_RECONCILIATION], true)) {
            if ($counts['unresolved'] > 0) {
                return $this->action('finish_reconciliation', 'Finish reconciliation', $counts['unresolved'].' service item(s) still need a used or not-used decision.', route('bookings.reconciliation.show', $booking), 'GET', 'module.bookings.update');
            }
            if (! $flags['has_final_invoice']) {
                return $this->action('generate_final_invoice', 'Generate final invoice', 'All services are reconciled and the final invoice can be issued.', route('bookings.invoices.final', $booking), 'POST', 'module.bookings.update');
            }

            return $this->action('review_settlement', 'Review settlement', 'Verify payments, adjustments and outstanding balance.', route('bookings.settlement.show', $booking), 'GET', 'booking_settlements.view');
        }

        if ($status === BookingWorkflow::STATUS_INVOICED) {
            if ($flags['payment_satisfied']) {
                return $this->action('mark_settled', 'Mark settlement as settled', 'Payments are complete. Finalize the settlement before closing.', route('bookings.settlement.show', $booking), 'GET', 'booking_settlements.mark_settled');
            }

            return $this->action('settle_payment', 'Settle outstanding payment', 'The final invoice still has an outstanding balance.', route('bookings.settlement.show', $booking), 'GET', 'booking_settlements.view');
        }

        if ($status === BookingWorkflow::STATUS_SETTLED) {
            return $this->action('close_booking', 'Close booking', 'Settlement passed. Close the booking to lock it.', route('bookings.settlement.close', $booking), 'POST', 'booking_settlements.close_booking');
        }

        return null;
    }

    private function action(string $key, string $label, string $description, string $url, string $method, ?string $permission): array
    {
        return [
            'key' => $key,
            'label' => ui_phrase($label),
            'description' => ui_phrase($description),
            'url' => $url,
            'method' => $method,
            'permission' => $permission,
        ];
    }

    private function allItemsReady($items): bool
    {
        $items = collect($items);
        if ($items->isEmpty()) {
            return false;
        }

        return $items->every(function (BookingItem $item): bool {
            if ((string) $item->status === BookingItem::STATUS_CANCELLED) {
                return true;
            }

            $voucherStatus = (string) ($item->voucher?->status ?? '');

            return (string) $item->status === BookingItem::STATUS_BOOKED
                && in_array($voucherStatus, [
                    BookingItemVoucher::STATUS_GENERATED,
                    BookingItemVoucher::STATUS_SENT_TO_VENDOR,
                    BookingItemVoucher::STATUS_CONFIRMED_BY_VENDOR,
                    BookingItemVoucher::STATUS_REISSUED,
                    BookingItemVoucher::STATUS_USED,
                ], true);
        });
    }

    private function allItemsResolved($items): bool
    {
        $items = collect($items);
        if ($items->isEmpty()) {
            return false;
        }

        return $items->every(
            fn (BookingItem $item) => in_array((string) $item->status, self::RESOLVED_ITEM_STATUSES, true)
        );
    }

    private function hasFinalInvoice(Booking $booking): bool
    {
        $booking->loadMissing('invoices');

        return ($booking->invoices ?? collect())->contains(
            fn (Invoice $invoice) => (string) ($invoice->invoice_type ?? '') === 'final'
                && ! in_array((string) $invoice->status, ['void', 'cancelled'], true)
        );
    }

    private function activityTitle(string $action): string
    {
        $labels = [
            'booking.created' => 'Booking created',
            'booking.updated' => 'Booking updated',
            'booking.cancelled' => 'Booking cancelled',
            'booking.auto_advanced' => 'Status advanced automatically',
            'operation.item_vendor_confirmed' => 'Vendor confirmed',
            'operation.item_vendor_not_available' => 'Vendor unavailable',
            'operation.hotel_stay_booked' => 'Hotel services booked',
            'operation.ready_to_operate' => 'Ready to operate',
            'operation.started' => 'Operation started',
            'operation.service_completed' => 'Service completed',
            'invoice.proforma_generated' => 'Proforma invoice generated',
            'invoice.final_generated' => 'Final invoice generated',
            'payment.created' => 'Payment recorded',
            'payment.confirmed' => 'Payment confirmed',
            'payment.rejected' => 'Payment rejected',
            'payment.cancelled' => 'Payment cancelled',
            'settlement.reviewed' => 'Settlement reviewed',
            'settlement.settled' => 'Settlement marked as settled',
        ];

        if (isset($labels[$action])) {
            return ui_phrase($labels[$action]);
        }

        return ucwords(str_replace(['.', '_'], ' ', $action));
    }

    private function activityDescription($activity): string
    {
        $properties = (array) ($activity->properties ?? []);
        foreach (['description', 'reason', 'to_status'] as $key) {
            $value = trim((string) ($properties[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }
}

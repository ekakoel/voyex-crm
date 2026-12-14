<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingAdjustment;
use App\Models\BookingItem;
use App\Models\BookingItemBookingLog;
use App\Models\BookingItemVoucher;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingExtraService
{
    public function __construct(
        private readonly BookingVoucherService $voucherService,
        private readonly InvoiceService $invoiceService,
        private readonly AdjustmentService $adjustmentService,
    ) {}

    public function addOperationalService(Booking $booking, array $data, int $actorId): array
    {
        return DB::transaction(function () use ($booking, $data, $actorId): array {
            $booking = Booking::query()->with('quotation')->lockForUpdate()->findOrFail($booking->id);
            $this->assertBookingMutable($booking);

            $serviceDate = Carbon::parse($data['service_date'])->startOfDay();
            $isPastService = $serviceDate->lt(today());
            $alreadyProvided = (bool) ($data['service_already_provided'] ?? false);

            if ($isPastService && ! $alreadyProvided) {
                throw ValidationException::withMessages([
                    'service_already_provided' => ui_phrase('This service date is in the past. Confirm that the service was already provided before recording it.'),
                ]);
            }
            if (! $isPastService && $alreadyProvided) {
                throw ValidationException::withMessages([
                    'service_already_provided' => ui_phrase('Only a service with a past service date can be recorded as already provided.'),
                ]);
            }
            if ((string) $booking->status === 'reconciliation' && (! $isPastService || ! $alreadyProvided)) {
                throw ValidationException::withMessages([
                    'service_date' => ui_phrase('During reconciliation, only services already provided on a past service date can be recorded.'),
                ]);
            }

            [$currencyCode, $exchangeRate] = $this->quotationCurrency($booking);
            $qty = max(1, (int) $data['qty']);
            $unitPriceIdr = round((float) $data['unit_price'] * $exchangeRate, 2);
            $totalIdr = round($unitPriceIdr * $qty, 2);
            $sourceInvoice = $this->latestIssuedInvoice($booking);

            $item = $booking->items()->create([
                'quotation_item_id' => null,
                'description' => trim((string) $data['description']),
                'qty' => $qty,
                'unit_price' => $unitPriceIdr,
                'total' => $totalIdr,
                'status' => BookingItem::STATUS_BOOKED,
                'dispatch_status' => BookingItem::DISPATCH_PENDING,
                'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
                'service_date' => $serviceDate->toDateString(),
                'serviceable_meta' => [
                    'origin' => 'booking_extra',
                    'extra_type' => 'operational_service',
                    'added_at' => now()->toIso8601String(),
                    'added_by' => $actorId,
                    'recorded_after_service_date' => $isPastService,
                    'service_already_provided' => $alreadyProvided,
                    'currency_code' => $currencyCode,
                    'exchange_rate_to_idr' => $exchangeRate,
                ],
            ]);

            BookingItemBookingLog::query()->create([
                'booking_item_id' => $item->id,
                'booked_at' => now(),
                'vendor_provider_item_name' => trim((string) $data['vendor_provider_item_name']),
                'contact_channel' => (string) $data['contact_channel'],
                'contact_value' => trim((string) ($data['contact_value'] ?? '')) ?: null,
                'contacted_person_name' => trim((string) $data['contacted_person_name']),
                'service_date' => $serviceDate->toDateString(),
                'confirmation_number' => trim((string) $data['confirmation_number']),
                'pax_adult' => (int) ($data['pax_adult'] ?? 0),
                'pax_child' => (int) ($data['pax_child'] ?? 0),
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                'created_by' => $actorId ?: null,
            ]);

            $voucher = $this->voucherService->generateOrRefresh($item);

            if ($alreadyProvided) {
                $item->forceFill([
                    'status' => BookingItem::STATUS_USED,
                    'dispatch_status' => BookingItem::DISPATCH_COMPLETED,
                ])->save();

                $voucher->forceFill([
                    'status' => BookingItemVoucher::STATUS_USED,
                    'used_at' => now(),
                    'updated_by' => $actorId ?: null,
                ])->save();
            }

            $adjustment = null;
            if ($sourceInvoice && $totalIdr > 0) {
                $adjustment = $this->createAdjustment(
                    $booking,
                    $item,
                    $sourceInvoice,
                    'additional_service',
                    'additional_service',
                    'charge',
                    $totalIdr,
                    trim((string) $data['description']),
                    ui_phrase('Operational service added after invoice issuance.'),
                    $currencyCode,
                    $exchangeRate,
                    $actorId
                );
            } elseif (! $sourceInvoice) {
                $this->invoiceService->generateProformaForBooking($booking->fresh(['quotation', 'items.voucher', 'items.quotationItem', 'additionalCharges', 'adjustments', 'invoices']));
            }

            $booking->logActivity('booking.extra_service_added', $booking, [
                'booking_item_id' => $item->id,
                'service_date' => $serviceDate->toDateString(),
                'recorded_after_service_date' => $isPastService,
                'service_already_provided' => $alreadyProvided,
                'adjustment_id' => $adjustment?->id,
            ]);

            return ['item' => $item->fresh(['voucher', 'latestBookingLog']), 'adjustment' => $adjustment];
        });
    }

    public function addAdditionalCharge(Booking $booking, array $data, int $actorId): BookingAdjustment
    {
        return DB::transaction(function () use ($booking, $data, $actorId): BookingAdjustment {
            $booking = Booking::query()->with('quotation')->lockForUpdate()->findOrFail($booking->id);
            $this->assertBookingMutable($booking);

            [$currencyCode, $exchangeRate] = $this->quotationCurrency($booking);
            $qty = max(1, (int) $data['qty']);
            $unitPriceIdr = round((float) $data['unit_price'] * $exchangeRate, 2);
            $totalIdr = round($unitPriceIdr * $qty, 2);

            if ($totalIdr <= 0) {
                throw ValidationException::withMessages([
                    'unit_price' => ui_phrase('Amount must be greater than zero.'),
                ]);
            }

            $sourceInvoice = $this->latestIssuedInvoice($booking);

            $adjustment = $this->createAdjustment(
                $booking,
                null,
                $sourceInvoice,
                'extra_charge',
                'extra_charge',
                'charge',
                $totalIdr,
                trim((string) $data['description']),
                trim((string) ($data['reason'] ?? '')) ?: ui_phrase('Additional charge added after booking.'),
                $currencyCode,
                $exchangeRate,
                $actorId,
                $qty,
                $unitPriceIdr
            );

            $booking->logActivity('booking.extra_charge_added', $booking, [
                'adjustment_id' => $adjustment->id,
                'adjustment_number' => $adjustment->adjustment_number,
                'amount_idr' => $totalIdr,
            ]);

            return $adjustment;
        });
    }

    public function cancelOperationalService(Booking $booking, BookingItem $bookingItem, array $data, int $actorId): array
    {
        return DB::transaction(function () use ($booking, $bookingItem, $data, $actorId): array {
            $booking = Booking::query()->with('quotation')->lockForUpdate()->findOrFail($booking->id);
            $this->assertBookingMutable($booking);

            $item = $booking->items()->with('voucher')->lockForUpdate()->findOrFail($bookingItem->id);
            if (data_get($item->serviceable_meta, 'origin') !== 'booking_extra') {
                throw ValidationException::withMessages([
                    'booking_item' => ui_phrase('Only services added through Booking Extras can be cancelled here.'),
                ]);
            }
            if (in_array((string) $item->status, [BookingItem::STATUS_USED, BookingItem::STATUS_CANCELLED], true)
                || (string) ($item->voucher?->status ?? '') === BookingItemVoucher::STATUS_USED) {
                throw ValidationException::withMessages([
                    'booking_item' => ui_phrase('Used or already cancelled services cannot be cancelled again.'),
                ]);
            }

            $serviceDate = $item->service_date ? Carbon::parse($item->service_date)->startOfDay() : null;
            if ($serviceDate && $serviceDate->lt(today()) && ! (bool) ($data['service_not_provided'] ?? false)) {
                throw ValidationException::withMessages([
                    'service_not_provided' => ui_phrase('Please confirm the service was not provided because its date has passed.'),
                ]);
            }

            [$currencyCode, $exchangeRate] = $this->quotationCurrency($booking);
            $totalIdr = max(0, (float) $item->total);
            $feeIdr = round((float) ($data['cancellation_fee'] ?? 0) * $exchangeRate, 2);
            if ($feeIdr > $totalIdr) {
                throw ValidationException::withMessages([
                    'cancellation_fee' => ui_phrase('Cancellation fee cannot exceed the service total.'),
                ]);
            }

            $sourceInvoice = $this->latestIssuedInvoice($booking);
            $extraAdjustment = $item->adjustments()
                ->where('adjustment_type', 'additional_service')
                ->latest('id')
                ->first();
            $creditSourceInvoice = null;

            if ($extraAdjustment && empty($extraAdjustment->generated_invoice_id)) {
                if (in_array((string) $extraAdjustment->status, ['draft', 'pending_approval', 'approved'], true)) {
                    $this->adjustmentService->cancel(
                        $extraAdjustment,
                        $actorId,
                        trim((string) $data['reason']) ?: ui_phrase('Service cancelled before billing.')
                    );
                }
            } elseif ($extraAdjustment && ! empty($extraAdjustment->generated_invoice_id)) {
                $generatedInvoice = $extraAdjustment->generatedInvoice;
                if ($generatedInvoice && (string) $generatedInvoice->status === 'draft') {
                    $this->invoiceService->markVoid($generatedInvoice, ui_phrase('Service cancelled before invoice issuance.'));
                    $extraAdjustment->update(['status' => 'cancelled']);
                } elseif ($generatedInvoice && in_array((string) $generatedInvoice->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true)) {
                    $creditSourceInvoice = $generatedInvoice;
                }
            } elseif ($sourceInvoice) {
                $creditSourceInvoice = $sourceInvoice;
            }

            $item->update([
                'status' => BookingItem::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_fee' => $feeIdr,
                'cancellation_fee_calculated' => $feeIdr,
                'cancellation_fee_overridden' => true,
            ]);

            if ($item->voucher && (string) $item->voucher->status !== BookingItemVoucher::STATUS_USED) {
                $item->voucher->update([
                    'status' => BookingItemVoucher::STATUS_CANCELLED,
                    'updated_by' => $actorId ?: null,
                ]);
            }

            $adjustments = collect();
            if ($creditSourceInvoice) {
                $creditIdr = max(0, round($totalIdr - $feeIdr, 2));
                if ($creditIdr > 0) {
                    $adjustments->push($this->createAdjustment(
                        $booking, $item, $creditSourceInvoice, 'refund', 'refund', 'credit',
                        $creditIdr, ui_phrase('Cancelled service credit'), trim((string) $data['reason']),
                        $currencyCode, $exchangeRate, $actorId
                    ));
                } else {
                    $adjustments->push($this->createAdjustment(
                        $booking, $item, $creditSourceInvoice, 'cancel_item', 'cancel_item', 'non_financial',
                        0, ui_phrase('Service cancellation record'), trim((string) $data['reason']),
                        $currencyCode, $exchangeRate, $actorId
                    ));
                }
            } elseif ($feeIdr > 0) {
                $adjustments->push($this->createAdjustment(
                    $booking, $item, $sourceInvoice, 'cancellation_fee', 'cancellation_fee', 'charge',
                    $feeIdr, ui_phrase('Cancellation Fee - :service', ['service' => $item->description]),
                    trim((string) $data['reason']), $currencyCode, $exchangeRate, $actorId
                ));
            }

            if (! $sourceInvoice && ! $creditSourceInvoice && $adjustments->isEmpty()) {
                $this->invoiceService->generateProformaForBooking($booking->fresh(['quotation', 'items.voucher', 'items.quotationItem', 'additionalCharges', 'adjustments', 'invoices']));
            }

            $booking->logActivity('booking.extra_service_cancelled', $booking, [
                'booking_item_id' => $item->id,
                'reason' => trim((string) $data['reason']),
                'cancellation_fee_idr' => $feeIdr,
                'adjustment_ids' => $adjustments->pluck('id')->all(),
            ]);

            return ['item' => $item->fresh(), 'adjustments' => $adjustments];
        });
    }

    private function createAdjustment(
        Booking $booking,
        ?BookingItem $item,
        ?Invoice $sourceInvoice,
        string $type,
        string $adjustmentType,
        string $impactType,
        float $amountIdr,
        string $title,
        string $reason,
        string $currencyCode,
        float $exchangeRate,
        int $actorId,
        int $qty = 1,
        ?float $unitPriceIdr = null
    ): BookingAdjustment {
        return $this->adjustmentService->createDraft($booking, [
            'booking_item_id' => $item?->id,
            'invoice_id' => $sourceInvoice?->id,
            'quotation_id' => $booking->quotation_id,
            'type' => $type,
            'adjustment_type' => $adjustmentType,
            'amount_type' => 'fixed',
            'title' => $title,
            'description' => $qty > 1 && $unitPriceIdr !== null
                ? ui_phrase('Quantity: :qty; Unit price (IDR): :amount', ['qty' => $qty, 'amount' => number_format($unitPriceIdr, 2, '.', ',')])
                : null,
            'reason' => $reason,
            'amount' => $amountIdr,
            'calculated_amount' => $amountIdr,
            'currency_code' => $currencyCode,
            'impact_type' => $impactType,
            'metadata' => [
                'source' => 'booking_extras',
                'amount_storage_currency' => 'IDR',
                'quotation_currency_code' => $currencyCode,
                'quotation_exchange_rate_to_idr' => $exchangeRate,
                'quantity' => $qty,
                'unit_price_idr' => $unitPriceIdr,
                'source_invoice_id' => $sourceInvoice?->id,
            ],
        ], $actorId);
    }

    private function quotationCurrency(Booking $booking): array
    {
        $currencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
        $exchangeRate = $currencyCode === 'IDR'
            ? 1.0
            : \App\Support\Currency::snapshotRate($currencyCode, $booking->quotation?->exchange_rate_to_idr);

        return [$currencyCode, $exchangeRate];
    }

    private function latestIssuedInvoice(Booking $booking): ?Invoice
    {
        $issuedInvoices = $booking->invoices()
            ->whereIn('status', ['issued', 'partially_paid', 'paid', 'overpaid']);

        return (clone $issuedInvoices)
            ->whereIn('invoice_type', ['final', 'proforma'])
            ->latest('id')
            ->first()
            ?? $issuedInvoices->latest('id')->first();
    }

    private function assertBookingMutable(Booking $booking): void
    {
        if (in_array((string) $booking->status, ['closed', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'booking' => ui_phrase('This booking is finalized and cannot be changed.'),
            ]);
        }
    }
}

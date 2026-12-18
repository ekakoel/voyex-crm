<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingAdjustment;
use App\Models\BookingItem;
use App\Models\BookingItemBookingLog;
use App\Models\BookingItemVoucher;
use App\Models\Invoice;
use Carbon\Carbon;
use App\Support\BookingServiceDateResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingExtraService
{
    public function __construct(
        private readonly BookingVoucherService $voucherService,
        private readonly InvoiceService $invoiceService,
        private readonly AdjustmentService $adjustmentService,
        private readonly BookingServiceCatalog $serviceCatalog,
    ) {}

    public function addScheduledService(Booking $booking, array $data, int $actorId): array
    {
        $booking->loadMissing(['quotation.itinerary']);
        $dayNumber = max(1, (int) ($data['day_number'] ?? 0));
        $durationDays = max(1, (int) ($booking->quotation?->duration_days ?? $booking->quotation?->itinerary?->duration_days ?? 1));
        if ($dayNumber > $durationDays) {
            throw ValidationException::withMessages([
                'day_number' => ui_phrase('Selected day is outside the booking duration.'),
            ]);
        }

        $serviceDate = BookingServiceDateResolver::resolve($booking->travel_date, $dayNumber);
        if (! $serviceDate) {
            throw ValidationException::withMessages([
                'day_number' => ui_phrase('Booking travel date is required to calculate the service day.'),
            ]);
        }

        $data['kind'] = 'scheduled_service';
        $data['day_number'] = $dayNumber;
        $data['service_date'] = $serviceDate->toDateString();
        $data['service_already_provided'] = (bool) ($data['service_already_provided'] ?? false);
        $data['vendor_provider_item_name'] = trim((string) ($data['vendor_provider_item_name'] ?? ''))
            ?: trim((string) ($data['description'] ?? ''));
        $data['contacted_person_name'] = trim((string) ($data['contacted_person_name'] ?? ''))
            ?: $data['vendor_provider_item_name'];
        $data['contact_channel'] = trim((string) ($data['contact_channel'] ?? 'other')) ?: 'other';
        $data['confirmation_number'] = trim((string) ($data['confirmation_number'] ?? '')) ?: 'Pending';

        return $this->addOperationalService($booking, $data, $actorId);
    }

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
            $serviceCategory = (string) ($data['service_category'] ?? '');
            $catalogSelection = ! empty($data['catalog_item_id'])
                ? $this->serviceCatalog->resolve($serviceCategory, (int) $data['catalog_item_id'], $serviceDate->toDateString())
                : $this->manualServiceSelection($data, $serviceCategory);
            $catalogModel = $catalogSelection['model'] ?? null;
            $catalogSnapshot = $catalogSelection['snapshot'];
            $catalogSnapshot['category'] = $catalogSelection['category'];
            $catalogSnapshot['label'] = $catalogSelection['label'];
            $catalogSnapshot['price_source'] = $catalogSelection['price_source'];
            $catalogSnapshot['default_price_idr'] = $catalogSelection['default_price_idr'];
            $catalogSnapshot['selected_unit_price_idr'] = $unitPriceIdr;
            $catalogSnapshot['captured_at'] = now()->toIso8601String();

            $item = $booking->items()->create([
                'quotation_item_id' => null,
                'description' => (string) $catalogSelection['label'],
                'qty' => $qty,
                'unit_price' => $unitPriceIdr,
                'total' => $totalIdr,
                'status' => BookingItem::STATUS_BOOKED,
                'dispatch_status' => BookingItem::DISPATCH_PENDING,
                'vendor_id' => $catalogSelection['vendor_id'] ?: null,
                'service_date' => $serviceDate->toDateString(),
                'day_number' => ! empty($data['day_number']) ? (int) $data['day_number'] : null,
                'serviceable_type' => $catalogSelection['serviceable_type'],
                'serviceable_id' => $catalogModel ? (int) $catalogModel->getKey() : null,
                'serviceable_meta' => [
                    'origin' => 'booking_extra',
                    'extra_type' => 'operational_service',
                    'added_at' => now()->toIso8601String(),
                    'added_by' => $actorId,
                    'recorded_after_service_date' => $isPastService,
                    'service_already_provided' => $alreadyProvided,
                    'currency_code' => $currencyCode,
                    'exchange_rate_to_idr' => $exchangeRate,
                    'catalog_snapshot' => $catalogSnapshot,
                ],
            ]);

            BookingItemBookingLog::query()->create([
                'booking_item_id' => $item->id,
                'booked_at' => now(),
                'vendor_provider_item_name' => trim((string) ($catalogSelection['vendor_name'] ?? ''))
                    ?: (trim((string) ($data['vendor_provider_item_name'] ?? '')) ?: (string) $catalogSelection['label']),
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
                    (string) $catalogSelection['label'],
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

    public function updateOperationalService(Booking $booking, BookingItem $bookingItem, array $data, int $actorId): BookingItem
    {
        return DB::transaction(function () use ($booking, $bookingItem, $data, $actorId): BookingItem {
            $booking = Booking::query()->with('quotation.itinerary')->lockForUpdate()->findOrFail($booking->id);
            $this->assertBookingMutable($booking);
            $item = $booking->items()->with(['voucher', 'adjustments.generatedInvoice', 'latestBookingLog'])->lockForUpdate()->findOrFail($bookingItem->id);

            if (data_get($item->serviceable_meta, 'origin') !== 'booking_extra'
                || in_array((string) $item->status, [BookingItem::STATUS_USED, BookingItem::STATUS_CANCELLED, BookingItem::STATUS_NOT_USED], true)
                || (string) ($item->voucher?->status ?? '') === BookingItemVoucher::STATUS_USED) {
                throw ValidationException::withMessages([
                    'booking_item' => ui_phrase('Only active, unused Booking Extras services can be edited.'),
                ]);
            }

            $dayNumber = (int) ($data['day_number'] ?? 0);
            $durationDays = max(1, (int) ($booking->quotation?->duration_days ?? $booking->quotation?->itinerary?->duration_days ?? 1));
            if ($dayNumber < 1 || $dayNumber > $durationDays) {
                throw ValidationException::withMessages([
                    'day_number' => ui_phrase('Selected day is outside the booking duration.'),
                ]);
            }
            $serviceDate = BookingServiceDateResolver::resolve($booking->travel_date, $dayNumber);
            if (! $serviceDate) {
                throw ValidationException::withMessages([
                    'day_number' => ui_phrase('Booking travel date is required to calculate the service day.'),
                ]);
            }

            $isPastService = $serviceDate->lt(today());
            $alreadyProvided = (bool) ($data['service_already_provided'] ?? false);
            if ($isPastService !== $alreadyProvided) {
                throw ValidationException::withMessages([
                    'service_already_provided' => $isPastService
                        ? ui_phrase('Confirm that the past service was already provided before saving.')
                        : ui_phrase('Only a service with a past service date can be recorded as already provided.'),
                ]);
            }
            if ((string) $booking->status === 'reconciliation' && ! $alreadyProvided) {
                throw ValidationException::withMessages([
                    'service_date' => ui_phrase('During reconciliation, only services already provided on a past service date can be edited.'),
                ]);
            }

            [$currencyCode, $exchangeRate] = $this->quotationCurrency($booking);
            $quantity = max(1, (int) $data['qty']);
            $unitPriceIdr = round((float) $data['unit_price'] * $exchangeRate, 2);
            $totalIdr = round($unitPriceIdr * $quantity, 2);
            $selection = ! empty($data['catalog_item_id'])
                ? $this->serviceCatalog->resolve((string) $data['service_category'], (int) $data['catalog_item_id'], $serviceDate->toDateString())
                : $this->manualServiceSelection($data, (string) $data['service_category']);
            $snapshot = array_merge((array) ($selection['snapshot'] ?? []), [
                'category' => $selection['category'],
                'label' => $selection['label'],
                'price_source' => $selection['price_source'],
                'default_price_idr' => $selection['default_price_idr'],
                'selected_unit_price_idr' => $unitPriceIdr,
                'captured_at' => now()->toIso8601String(),
            ]);

            $oldTotalIdr = (float) $item->total;
            $oldDescription = (string) $item->description;
            $oldServiceDate = optional($item->service_date)->toDateString();
            $changeReason = trim((string) ($data['reason'] ?? '')) ?: ui_phrase('Booking extra service details updated.');
            $item->fill([
                'description' => (string) $selection['label'],
                'qty' => $quantity,
                'unit_price' => $unitPriceIdr,
                'total' => $totalIdr,
                'vendor_id' => $selection['vendor_id'] ?: null,
                'service_date' => $serviceDate->toDateString(),
                'day_number' => $dayNumber,
                'serviceable_type' => $selection['serviceable_type'],
                'serviceable_id' => $selection['model'] ? (int) $selection['model']->getKey() : null,
                'serviceable_meta' => array_merge((array) ($item->serviceable_meta ?? []), [
                    'origin' => 'booking_extra',
                    'extra_type' => 'operational_service',
                    'recorded_after_service_date' => $isPastService,
                    'service_already_provided' => $alreadyProvided,
                    'currency_code' => $currencyCode,
                    'exchange_rate_to_idr' => $exchangeRate,
                    'catalog_snapshot' => $snapshot,
                    'last_edited_by' => $actorId,
                    'last_edited_at' => now()->toIso8601String(),
                ]),
            ]);
            if ($alreadyProvided) {
                $item->status = BookingItem::STATUS_BOOKED;
            }
            $item->save();

            $providerName = trim((string) ($data['vendor_provider_item_name'] ?? ''))
                ?: trim((string) ($selection['vendor_name'] ?? ''))
                ?: (string) $selection['label'];
            $item->bookingLogs()->create([
                'booked_at' => now(),
                'vendor_provider_item_name' => $providerName,
                'contact_channel' => (string) ($data['contact_channel'] ?? 'other'),
                'contact_value' => trim((string) ($data['contact_value'] ?? '')) ?: null,
                'contacted_person_name' => trim((string) ($data['contacted_person_name'] ?? '')) ?: $providerName,
                'service_date' => $serviceDate->toDateString(),
                'confirmation_number' => trim((string) ($data['confirmation_number'] ?? '')) ?: 'Pending',
                'pax_adult' => (int) ($data['pax_adult'] ?? 0),
                'pax_child' => (int) ($data['pax_child'] ?? 0),
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                'created_by' => $actorId ?: null,
            ]);

            $voucher = $item->voucher;
            if ($voucher) {
                if ((string) $voucher->status === BookingItemVoucher::STATUS_CANCELLED) {
                    $voucher = $this->voucherService->generateOrRefresh($item->fresh());
                } else {
                    $voucher = $this->voucherService->reissue($item->fresh());
                }
            } else {
                $voucher = $this->voucherService->generateOrRefresh($item->fresh());
            }
            if ($alreadyProvided) {
                $item->forceFill(['status' => BookingItem::STATUS_USED, 'dispatch_status' => BookingItem::DISPATCH_COMPLETED])->save();
                $voucher->forceFill(['status' => BookingItemVoucher::STATUS_USED, 'used_at' => now(), 'updated_by' => $actorId ?: null])->save();
            }

            $serviceAdjustment = $item->adjustments
                ->where('adjustment_type', 'additional_service')
                ->whereIn('status', ['approved', 'applied'])
                ->sortByDesc('id')
                ->first();
            if ($serviceAdjustment) {
                $generatedInvoice = $serviceAdjustment->generatedInvoice;
                if ($generatedInvoice && (! $generatedInvoice->isEditable() || $generatedInvoice->hasActivePayments())) {
                    throw ValidationException::withMessages([
                        'booking_item' => ui_phrase('This service has an issued or paid adjustment invoice and cannot be edited. Add a new booking adjustment to preserve its billing history.'),
                    ]);
                }

                $adjustmentMetadata = (array) ($serviceAdjustment->metadata ?? []);
                $adjustmentMetadata['quantity'] = $quantity;
                $adjustmentMetadata['unit_price_idr'] = $unitPriceIdr;
                $adjustmentMetadata['quotation_currency_code'] = $currencyCode;
                $adjustmentMetadata['quotation_exchange_rate_to_idr'] = $exchangeRate;
                $adjustmentMetadata['last_edited_by'] = $actorId;
                $adjustmentMetadata['last_edited_at'] = now()->toIso8601String();
                $serviceAdjustment->update([
                    'title' => (string) $selection['label'],
                    'amount' => $totalIdr,
                    'calculated_amount' => $totalIdr,
                    'currency_code' => $currencyCode,
                    'description' => ui_phrase('Quantity: :qty; Unit price (IDR): :amount', [
                        'qty' => $quantity,
                        'amount' => number_format($unitPriceIdr, 2, '.', ','),
                    ]),
                    'reason' => $changeReason,
                    'metadata' => $adjustmentMetadata,
                ]);

                if ($generatedInvoice) {
                    $generatedInvoice->fill(array_merge($this->invoiceService->computeAmounts($totalIdr), [
                        'notes' => (string) $selection['label'].' | '.$changeReason,
                    ]));
                    $generatedInvoice->save();
                } else {
                    $this->invoiceService->generateProformaForBooking($booking->fresh(['quotation', 'items.voucher', 'items.quotationItem', 'additionalCharges', 'adjustments', 'invoices']));
                }
            } else {
                $sourceInvoice = $this->latestIssuedInvoice($booking);
                if ($sourceInvoice && $totalIdr > 0) {
                    $this->createAdjustment(
                        $booking, $item, $sourceInvoice, 'additional_service', 'additional_service', 'charge',
                        $totalIdr, (string) $selection['label'], $changeReason,
                        $currencyCode, $exchangeRate, $actorId, $quantity, $unitPriceIdr
                    );
                } else {
                    $this->invoiceService->generateProformaForBooking($booking->fresh(['quotation', 'items.voucher', 'items.quotationItem', 'additionalCharges', 'adjustments', 'invoices']));
                }
            }

            $booking->logActivity('booking.extra_service_updated', $booking, [
                'booking_item_id' => $item->id,
                'previous_description' => $oldDescription,
                'updated_description' => (string) $selection['label'],
                'previous_service_date' => $oldServiceDate,
                'previous_total_idr' => $oldTotalIdr,
                'updated_total_idr' => $totalIdr,
                'service_date' => $serviceDate->toDateString(),
                'reason' => $changeReason,
                'voucher_number' => (string) ($voucher->voucher_number ?? ''),
            ]);

            return $item->fresh(['voucher', 'latestBookingLog']);
        });
    }

    public function addAdditionalCharge(Booking $booking, array $data, int $actorId): BookingAdjustment
    {
        return DB::transaction(function () use ($booking, $data, $actorId): BookingAdjustment {
            $booking = Booking::query()->with('quotation.itinerary')->lockForUpdate()->findOrFail($booking->id);
            $this->assertBookingMutable($booking);
            [$dayNumber, $serviceDate] = $this->resolveBookingServiceDay($booking, $data['day_number'] ?? null);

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
                $unitPriceIdr,
                [
                    'day_number' => $dayNumber,
                    'service_date' => $serviceDate->toDateString(),
                ]
            );

            $booking->logActivity('booking.extra_charge_added', $booking, [
                'adjustment_id' => $adjustment->id,
                'adjustment_number' => $adjustment->adjustment_number,
                'day_number' => $dayNumber,
                'service_date' => $serviceDate->toDateString(),
                'amount_idr' => $totalIdr,
            ]);

            return $adjustment;
        });
    }

    public function updateAdditionalCharge(Booking $booking, BookingAdjustment $adjustment, array $data, int $actorId): BookingAdjustment
    {
        return DB::transaction(function () use ($booking, $adjustment, $data, $actorId): BookingAdjustment {
            $booking = Booking::query()->with('quotation.itinerary')->lockForUpdate()->findOrFail($booking->id);
            $this->assertBookingMutable($booking);
            $adjustment = $booking->adjustments()->with('generatedInvoice')->lockForUpdate()->findOrFail($adjustment->id);
            [$dayNumber, $serviceDate] = $this->resolveBookingServiceDay($booking, $data['day_number'] ?? null);

            if ((string) $adjustment->type !== 'extra_charge'
                || data_get($adjustment->metadata, 'source') !== 'booking_extras'
                || ! in_array((string) $adjustment->status, ['approved', 'applied'], true)) {
                throw ValidationException::withMessages([
                    'adjustment' => ui_phrase('Only active additional charges created from Booking Extras can be edited.'),
                ]);
            }

            $generatedInvoice = $adjustment->generatedInvoice;
            if ($generatedInvoice && (! $generatedInvoice->isEditable() || $generatedInvoice->hasActivePayments())) {
                throw ValidationException::withMessages([
                    'adjustment' => ui_phrase('This additional charge is already invoiced and cannot be edited. Use a new adjustment instead.'),
                ]);
            }

            $includedProformaId = (int) data_get($adjustment->metadata, 'included_in_proforma_id', 0);
            $includedProforma = $includedProformaId > 0
                ? Invoice::query()->with('payments')->lockForUpdate()->where('booking_id', $booking->id)->find($includedProformaId)
                : null;
            if ($includedProforma && (! $includedProforma->isEditable() || $includedProforma->hasActivePayments())) {
                throw ValidationException::withMessages([
                    'adjustment' => ui_phrase('This additional charge is already included in a locked invoice or has payment activity. Create a separate financial adjustment instead.'),
                ]);
            }

            [$currencyCode, $exchangeRate] = $this->quotationCurrency($booking);
            $quantity = max(1, (int) $data['qty']);
            $unitPriceIdr = round((float) $data['unit_price'] * $exchangeRate, 2);
            $totalIdr = round($unitPriceIdr * $quantity, 2);
            if ($totalIdr <= 0) {
                throw ValidationException::withMessages([
                    'unit_price' => ui_phrase('Amount must be greater than zero.'),
                ]);
            }

            $metadata = (array) ($adjustment->metadata ?? []);
            $metadata = array_merge($metadata, [
                'source' => 'booking_extras',
                'quantity' => $quantity,
                'unit_price_idr' => $unitPriceIdr,
                'quotation_currency_code' => $currencyCode,
                'quotation_exchange_rate_to_idr' => $exchangeRate,
                'day_number' => $dayNumber,
                'service_date' => $serviceDate->toDateString(),
                'last_edited_by' => $actorId,
                'last_edited_at' => now()->toIso8601String(),
            ]);
            $adjustment->update([
                'title' => trim((string) $data['description']),
                'reason' => trim((string) ($data['reason'] ?? '')) ?: ui_phrase('Additional charge updated.'),
                'amount' => $totalIdr,
                'calculated_amount' => $totalIdr,
                'currency_code' => $currencyCode,
                'metadata' => $metadata,
                'description' => ui_phrase('Quantity: :qty; Unit price (IDR): :amount', [
                    'qty' => $quantity,
                    'amount' => number_format($unitPriceIdr, 2, '.', ','),
                ]),
            ]);

            if ($generatedInvoice) {
                $amounts = $this->invoiceService->computeAmounts($totalIdr);
                $generatedInvoice->fill(array_merge($amounts, [
                    'notes' => trim((string) $data['description']).' | '.trim((string) ($data['reason'] ?? '')),
                ]));
                $generatedInvoice->save();
            } elseif ($includedProforma) {
                $this->invoiceService->generateProformaForBooking($booking->fresh());
            }

            $booking->logActivity('booking.extra_charge_updated', $booking, [
                'adjustment_id' => $adjustment->id,
                'adjustment_number' => $adjustment->adjustment_number,
                'amount_idr' => $totalIdr,
            ]);

            return $adjustment->fresh(['generatedInvoice']);
        });
    }

    public function cancelAdditionalCharge(Booking $booking, BookingAdjustment $adjustment, string $reason, int $actorId): BookingAdjustment
    {
        return DB::transaction(function () use ($booking, $adjustment, $reason, $actorId): BookingAdjustment {
            $booking = Booking::query()->with('quotation')->lockForUpdate()->findOrFail($booking->id);
            $this->assertBookingMutable($booking);

            $adjustment = $booking->adjustments()
                ->with(['generatedInvoice.payments'])
                ->lockForUpdate()
                ->findOrFail($adjustment->id);

            if ((string) $adjustment->type !== 'extra_charge'
                || data_get($adjustment->metadata, 'source') !== 'booking_extras'
                || ! in_array((string) $adjustment->status, ['approved', 'applied'], true)) {
                throw ValidationException::withMessages([
                    'adjustment' => ui_phrase('Only active additional charges created from Booking Extras can be cancelled.'),
                ]);
            }

            $generatedInvoice = $adjustment->generatedInvoice;
            if ($generatedInvoice && (! $generatedInvoice->isEditable() || $generatedInvoice->hasActivePayments())) {
                throw ValidationException::withMessages([
                    'adjustment' => ui_phrase('This additional charge is already invoiced or has payment activity. Create a separate financial adjustment instead of cancelling it directly.'),
                ]);
            }

            $includedProformaId = (int) data_get($adjustment->metadata, 'included_in_proforma_id', 0);
            $includedProforma = $includedProformaId > 0
                ? Invoice::query()->with('payments')->lockForUpdate()->where('booking_id', $booking->id)->find($includedProformaId)
                : null;
            if ($includedProforma && (! $includedProforma->isEditable() || $includedProforma->hasActivePayments())) {
                throw ValidationException::withMessages([
                    'adjustment' => ui_phrase('This additional charge is already included in a locked invoice or has payment activity. Create a separate financial adjustment instead of cancelling it directly.'),
                ]);
            }

            if ($generatedInvoice) {
                $this->invoiceService->markVoid(
                    $generatedInvoice,
                    ui_phrase('Additional charge cancelled: :reason', ['reason' => trim($reason)])
                );
            }

            $metadata = (array) ($adjustment->metadata ?? []);
            $metadata = array_merge($metadata, [
                'cancel_reason' => trim($reason),
                'cancelled_by' => $actorId,
                'cancelled_at' => now()->toIso8601String(),
            ]);

            $adjustment->update([
                'status' => 'cancelled',
                'metadata' => $metadata,
            ]);

            if (! $generatedInvoice && $includedProforma) {
                $this->invoiceService->generateProformaForBooking($booking->fresh());
            }

            $booking->logActivity('booking.extra_charge_cancelled', $booking, [
                'adjustment_id' => $adjustment->id,
                'adjustment_number' => $adjustment->adjustment_number,
                'reason' => trim($reason),
            ]);

            return $adjustment->fresh(['generatedInvoice']);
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
        ?float $unitPriceIdr = null,
        array $metadata = []
    ): BookingAdjustment {
        return $this->adjustmentService->createAndApply($booking, [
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
            ] + $metadata,
        ], $actorId);
    }

    private function manualServiceSelection(array $data, string $category): array
    {
        if (($data['kind'] ?? null) !== 'scheduled_service' || ($data['service_source'] ?? null) !== 'manual') {
            throw ValidationException::withMessages([
                'catalog_item_id' => ui_phrase('Select an active service from the catalog.'),
            ]);
        }

        $entryParts = array_map('trim', explode(',', (string) ($data['service_entry'] ?? '')));
        $entryParts = array_values(array_filter($entryParts, static fn (string $part): bool => $part !== ''));
        $label = trim((string) ($data['description'] ?? '')) ?: (string) ($entryParts[0] ?? '');
        if ($label === '') {
            throw ValidationException::withMessages([
                'description' => ui_phrase('Enter a service name or choose an item from the service catalog.'),
            ]);
        }

        $providerName = trim((string) ($data['vendor_provider_item_name'] ?? '')) ?: (string) ($entryParts[1] ?? '');
        $location = (string) ($entryParts[2] ?? '');

        return [
            'id' => null,
            'category' => $category,
            'label' => $label,
            'serviceable_type' => null,
            'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
            'vendor_name' => $providerName,
            'default_price_idr' => 0.0,
            'price_source' => 'manual',
            'snapshot' => [
                'source' => 'manual',
                'category' => $category,
                'label' => $label,
                'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
                'vendor_name' => $providerName,
                'location' => $location,
            ],
            'model' => null,
        ];
    }

    private function resolveBookingServiceDay(Booking $booking, mixed $dayNumber): array
    {
        $dayNumber = filter_var($dayNumber, FILTER_VALIDATE_INT);
        $durationDays = max(1, (int) ($booking->quotation?->duration_days ?? $booking->quotation?->itinerary?->duration_days ?? 1));

        if (! $dayNumber || $dayNumber < 1 || $dayNumber > $durationDays) {
            throw ValidationException::withMessages([
                'day_number' => ui_phrase('Selected day is outside the booking duration.'),
            ]);
        }

        $serviceDate = BookingServiceDateResolver::resolve($booking->travel_date, $dayNumber);
        if (! $serviceDate) {
            throw ValidationException::withMessages([
                'day_number' => ui_phrase('Booking travel date is required to calculate the service day.'),
            ]);
        }

        return [$dayNumber, $serviceDate];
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
        if ($booking->isLockedForChanges()) {
            throw ValidationException::withMessages([
                'booking' => ui_phrase('This booking is finalized and cannot be changed.'),
            ]);
        }
    }
}

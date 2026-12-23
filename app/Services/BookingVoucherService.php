<?php

namespace App\Services;

use App\Models\BookingItem;
use App\Models\BookingItemVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingVoucherService
{
    public function generateOrRefresh(BookingItem $bookingItem, bool $force = false): BookingItemVoucher
    {
        return DB::transaction(function () use ($bookingItem, $force): BookingItemVoucher {
            $lockedBookingItem = BookingItem::query()
                ->whereKey($bookingItem->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            return $this->generateOrRefreshLocked($lockedBookingItem, $force);
        });
    }

    /**
     * Generate a voucher for a newly booked service or automatically reissue it
     * when the booked service source data has changed.
     */
    public function synchronize(BookingItem $bookingItem): BookingItemVoucher
    {
        return DB::transaction(function () use ($bookingItem): BookingItemVoucher {
            $lockedBookingItem = BookingItem::query()
                ->whereKey($bookingItem->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedBookingItem->load([
                'booking.quotation.inquiry.customer',
                'booking.quotation.itinerary',
                'serviceable',
                'latestBookingLog',
                'quotationItem',
                'voucher',
            ]);
            $booking = $lockedBookingItem->booking()->lockForUpdate()->firstOrFail();
            $lockedBookingItem->setRelation('booking', $booking);

            $voucher = $lockedBookingItem->voucher;
            if (
                $voucher
                && ! in_array((string) $voucher->status, [
                    BookingItemVoucher::STATUS_CANCELLED,
                    BookingItemVoucher::STATUS_USED,
                ], true)
                && $this->isSourceUpdated($lockedBookingItem)
            ) {
                return $this->reissueLocked($lockedBookingItem);
            }

            return $this->generateOrRefreshLocked($lockedBookingItem);
        });
    }

    private function generateOrRefreshLocked(BookingItem $bookingItem, bool $force = false): BookingItemVoucher
    {
        $bookingItem->load([
            'booking.quotation.inquiry.customer',
            'booking.quotation.itinerary',
            'serviceable',
            'latestBookingLog',
            'quotationItem',
            'voucher',
        ]);
        $booking = $bookingItem->booking()->lockForUpdate()->firstOrFail();
        $bookingItem->setRelation('booking', $booking);
        $this->assertVoucherEligible($bookingItem);

        $this->assertPdfRenderingAvailable();

        $voucher = $bookingItem->voucher;
        $isReplacement = $voucher && (string) $voucher->status === BookingItemVoucher::STATUS_CANCELLED;

        if ($voucher && (string) $voucher->status === BookingItemVoucher::STATUS_USED) {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('A used voucher cannot be replaced.'),
            ]);
        }

        if ($isReplacement) {
            $this->archiveVoucherRevision($voucher);
            $nextRevision = max(1, (int) ($voucher->revision_number ?? 1)) + 1;
            [$voucherNumber, $revisionNumber] = $this->buildReissuedVoucherNumber(
                (string) ($voucher->voucher_number ?? ''),
                $nextRevision
            );
            $voucher->voucher_number = $voucherNumber;
            $voucher->revision_number = $revisionNumber;
            $voucher->status = BookingItemVoucher::STATUS_DRAFT;
            $voucher->issued_at = null;
            $voucher->used_at = null;
        } elseif (! $voucher) {
            $voucher = new BookingItemVoucher;
            $voucher->booking_item_id = $bookingItem->id;
            $voucher->voucher_number = $this->generateVoucherNumber();
            $voucher->revision_number = 1;
            $voucher->created_by = auth()->id();
        }

        if ($voucher->exists && ! $isReplacement && $this->isSourceUpdated($bookingItem) && ! $force) {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('Voucher source has changed. Please reissue voucher to apply latest data.'),
            ]);
        }

        $voucher->fill($this->draftPayloadFromItem($bookingItem));
        if (! $voucher->exists || in_array((string) $voucher->status, ['', BookingItemVoucher::STATUS_DRAFT], true)) {
            $voucher->status = $this->resolveStatusFromBooking($bookingItem);
        }
        if (in_array((string) $voucher->status, [BookingItemVoucher::STATUS_GENERATED, BookingItemVoucher::STATUS_REISSUED], true) && ! $voucher->issued_at) {
            $voucher->issued_at = now();
        }
        if ($voucher->status !== BookingItemVoucher::STATUS_USED) {
            $voucher->used_at = null;
        }
        $voucher->source_hash = $this->computeSourceHash($bookingItem);
        $voucher->updated_by = auth()->id();
        $voucher->save();

        // Voucher issuance is the single source of truth for service readiness.
        if ((string) $bookingItem->dispatch_status !== BookingItem::DISPATCH_COMPLETED) {
            $bookingItem->forceFill([
                'dispatch_status' => BookingItem::DISPATCH_READY,
            ])->save();
        }

        return $voucher;
    }

    private function archiveVoucherRevision(BookingItemVoucher $voucher): void
    {
        $snapshot = $voucher->only([
            'id',
            'booking_item_id',
            'voucher_number',
            'revision_number',
            'status',
            'tour_name',
            'service_date',
            'service_time',
            'vendor_contact_name',
            'vendor_contact_phone',
            'vendor_contact_email',
            'pickup_location',
            'confirmation_code',
            'source_hash',
            'issued_at',
            'used_at',
            'created_by',
            'updated_by',
        ]);

        DB::table('booking_item_voucher_histories')->insert([
            'booking_item_id' => (int) $voucher->booking_item_id,
            'booking_item_voucher_id' => (int) $voucher->id,
            'voucher_number' => (string) $voucher->voucher_number,
            'revision_number' => (int) ($voucher->revision_number ?? 1),
            'status' => (string) $voucher->status,
            'voucher_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            'archived_by' => auth()->id(),
            'archived_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function computeSourceHash(BookingItem $bookingItem, bool $includeOperationalStatus = false): string
    {
        $bookingItem->loadMissing([
            'booking.quotation.inquiry.customer',
            'booking.quotation.itinerary',
            'serviceable',
            'latestBookingLog',
        ]);

        $quotation = $bookingItem->booking?->quotation;
        $inquiry = $quotation?->inquiry;
        $customer = $inquiry?->customer;
        $itinerary = $quotation?->itinerary;
        $serviceable = $bookingItem->serviceable;
        $serviceableHasVendor = is_object($serviceable) && method_exists($serviceable, 'vendor');

        $payload = [
            'booking_item_id' => (int) $bookingItem->id,
            'description' => (string) ($bookingItem->description ?? ''),
            'qty' => (int) ($bookingItem->qty ?? 0),
            'unit_price' => (float) ($bookingItem->unit_price ?? 0),
            'serviceable_type' => (string) ($bookingItem->serviceable_type ?? ''),
            'serviceable_id' => (int) ($bookingItem->serviceable_id ?? 0),
            'day_number' => (int) ($bookingItem->day_number ?? 0),
            'booking_number' => (string) ($bookingItem->booking?->booking_number ?? ''),
            'travel_date' => optional($bookingItem->booking?->travel_date)->format('Y-m-d'),
            'order_number' => (string) ($quotation?->order_number ?? ''),
            'quotation_number' => (string) ($quotation?->quotation_number ?? ''),
            'inquiry_number' => (string) ($inquiry?->inquiry_number ?? ''),
            'customer_name' => (string) ($customer?->name ?? ''),
            'itinerary_title' => (string) ($itinerary?->title ?? ''),
            'vendor_name' => $serviceableHasVendor ? (string) ($bookingItem->serviceable?->vendor?->name ?? '') : '',
            'vendor_address' => $serviceableHasVendor ? (string) ($bookingItem->serviceable?->vendor?->address ?? '') : '',
            'vendor_location' => $serviceableHasVendor ? (string) ($bookingItem->serviceable?->vendor?->location ?? '') : '',
            'vendor_phone' => $serviceableHasVendor ? (string) ($bookingItem->serviceable?->vendor?->contact_phone ?? '') : '',
            'vendor_email' => $serviceableHasVendor ? (string) ($bookingItem->serviceable?->vendor?->contact_email ?? '') : '',
            ...($includeOperationalStatus ? ['booking_item_status' => (string) ($bookingItem->status ?? '')] : []),
            'booking_log' => [
                'vendor_provider_item_name' => (string) ($bookingItem->latestBookingLog?->vendor_provider_item_name ?? ''),
                'contact_channel' => (string) ($bookingItem->latestBookingLog?->contact_channel ?? ''),
                'contact_value' => (string) ($bookingItem->latestBookingLog?->contact_value ?? ''),
                'contacted_person_name' => (string) ($bookingItem->latestBookingLog?->contacted_person_name ?? ''),
                'service_date' => optional($bookingItem->latestBookingLog?->service_date)->format('Y-m-d'),
                'confirmation_number' => (string) ($bookingItem->latestBookingLog?->confirmation_number ?? ''),
                'pax_adult' => (int) ($bookingItem->latestBookingLog?->pax_adult ?? 0),
                'pax_child' => (int) ($bookingItem->latestBookingLog?->pax_child ?? 0),
            ],
        ];

        return hash('sha256', json_encode($payload));
    }

    public function isSourceUpdated(BookingItem $bookingItem): bool
    {
        $voucher = $bookingItem->voucher;
        if (! $voucher || ! $voucher->source_hash) {
            return false;
        }

        if ($voucher->source_hash === $this->computeSourceHash($bookingItem)) {
            return false;
        }

        // Preserve existing voucher hashes that included operational status.
        return $voucher->source_hash !== $this->computeSourceHash($bookingItem, true);
    }

    public function draftPayloadFromItem(BookingItem $bookingItem): array
    {
        return $this->buildPayloadFromSources($bookingItem);
    }

    public function assertPdfRenderingAvailable(): void
    {
        if (! extension_loaded('gd')) {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('Voucher PDF cannot be generated because the PHP GD extension is not enabled. Enable GD before issuing vouchers.'),
            ]);
        }
    }

    public function assertVoucherEligible(BookingItem $bookingItem): void
    {
        if ($bookingItem->isCancelled() || (string) ($bookingItem->status ?? '') !== BookingItem::STATUS_BOOKED) {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('Voucher can only be generated for a booked service item.'),
            ]);
        }

        $bookingItem->loadMissing(['booking', 'quotationItem']);
        if ($bookingItem->booking?->isFinal()) {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('Booking is final and cannot be edited.'),
            ]);
        }
        if ((string) ($bookingItem->booking?->status ?? '') === 'cancelled') {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('Voucher cannot be generated for a cancelled booking.'),
            ]);
        }

        if ($bookingItem->quotationItem && $bookingItem->quotationItem->isHotelService() && ! $bookingItem->hotel_confirmation_number) {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('Hotel Confirmation Number is required before generating a voucher.'),
            ]);
        }
    }

    public function resolveStatusFromBooking(BookingItem $bookingItem): string
    {
        if ($bookingItem->isCancelled() || (string) ($bookingItem->booking?->status ?? '') === 'cancelled') {
            return BookingItemVoucher::STATUS_CANCELLED;
        }

        return BookingItemVoucher::STATUS_GENERATED;
    }

    public function reissue(BookingItem $bookingItem): BookingItemVoucher
    {
        return DB::transaction(function () use ($bookingItem): BookingItemVoucher {
            $lockedBookingItem = BookingItem::query()
                ->whereKey($bookingItem->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedBookingItem->load([
                'booking.quotation.inquiry.customer',
                'booking.quotation.itinerary',
                'serviceable',
                'latestBookingLog',
                'quotationItem',
                'voucher',
            ]);
            $booking = $lockedBookingItem->booking()->lockForUpdate()->firstOrFail();
            $lockedBookingItem->setRelation('booking', $booking);

            return $this->reissueLocked($lockedBookingItem);
        });
    }

    private function reissueLocked(BookingItem $bookingItem): BookingItemVoucher
    {
        $this->assertVoucherEligible($bookingItem);

        $voucher = $bookingItem->voucher;
        if (! $voucher) {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('Generate the voucher before reissuing it.'),
            ]);
        }
        if (in_array((string) $voucher->status, [BookingItemVoucher::STATUS_USED, BookingItemVoucher::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'booking_item_id' => ui_phrase('Used or cancelled vouchers cannot be reissued.'),
            ]);
        }

        // Preserve the previously issued voucher snapshot before updating its data.
        $this->archiveVoucherRevision($voucher);

        $voucher = $this->generateOrRefreshLocked($bookingItem, true);
        $nextRevision = max(1, (int) ($voucher->revision_number ?? 1)) + 1;
        [$voucherNumber, $revisionNumber] = $this->buildReissuedVoucherNumber(
            (string) ($voucher->voucher_number ?? ''),
            $nextRevision
        );

        $voucher->revision_number = $revisionNumber;
        $voucher->voucher_number = $voucherNumber;
        $voucher->status = BookingItemVoucher::STATUS_REISSUED;
        $voucher->issued_at = now();
        $voucher->updated_by = auth()->id();
        $voucher->save();

        return $voucher;
    }

    private function buildPayloadFromSources(BookingItem $bookingItem): array
    {
        $quotation = $bookingItem->booking?->quotation;
        $inquiry = $quotation?->inquiry;
        $customer = $inquiry?->customer;
        $itinerary = $quotation?->itinerary;

        $latestLog = $bookingItem->latestBookingLog;
        $vendorName = trim((string) ($latestLog?->vendor_provider_item_name ?? ''));
        $vendorPhone = null;
        $vendorEmail = null;
        $channel = strtolower(trim((string) ($latestLog?->contact_channel ?? '')));
        $contactValue = trim((string) ($latestLog?->contact_value ?? ''));
        if ($contactValue !== '') {
            if ($channel === 'email') {
                $vendorEmail = $contactValue;
            } else {
                $vendorPhone = $contactValue;
            }
        }

        $customerAgentName = $this->resolveCustomerAgentName($bookingItem);
        $orderNumber = trim((string) ($quotation?->order_number ?? ''));
        $tourName = $customerAgentName !== '' && $orderNumber !== ''
            ? trim($orderNumber.' - '.$customerAgentName)
            : null;

        return [
            'tour_name' => $tourName,
            'service_date' => $latestLog?->service_date ?? $bookingItem->booking?->travel_date,
            'service_time' => null,
            'vendor_contact_name' => $vendorName,
            'vendor_contact_phone' => $vendorPhone,
            'vendor_contact_email' => $vendorEmail,
            'pickup_location' => null,
            'confirmation_code' => trim((string) ($latestLog?->confirmation_number ?? '')) !== ''
                ? trim((string) $latestLog?->confirmation_number)
                : strtoupper(substr(hash('sha1', (string) $bookingItem->id.'|'.(string) ($quotation?->order_number ?? '')), 0, 10)),
        ];
    }

    private function resolveCustomerAgentName(BookingItem $bookingItem): string
    {
        $quotation = $bookingItem->booking?->quotation;
        $customerName = trim((string) ($quotation?->inquiry?->customer?->name ?? ''));

        return $customerName;
    }

    private function generateVoucherNumber(): string
    {
        do {
            $number = 'VCH-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        } while (BookingItemVoucher::query()->where('voucher_number', $number)->exists());

        return $number;
    }

    private function buildReissuedVoucherNumber(string $currentNumber, int $revisionNumber): array
    {
        $base = trim($currentNumber);
        if ($base === '') {
            return [$this->generateVoucherNumber(), max(1, $revisionNumber)];
        }

        $base = preg_replace('/-R\d+$/', '', $base) ?: $base;
        $revisionNumber = max(2, $revisionNumber);
        do {
            $candidate = $base.'-R'.$revisionNumber;
            if (! BookingItemVoucher::query()->where('voucher_number', $candidate)->exists()) {
                break;
            }
            $revisionNumber++;
        } while (true);

        return [Str::upper($candidate), $revisionNumber];
    }
}

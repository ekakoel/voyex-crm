<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\BookingItem;
use App\Models\BookingItemVoucher;
use App\Models\FoodBeverage;
use App\Models\HotelRoom;
use App\Models\IslandTransfer;
use App\Models\TransportUnit;
use App\Services\BookingVoucherService;
use App\Support\Workflow\VoucherWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PDF;

class BookingItemVoucherController extends Controller
{
    public function __construct(private readonly BookingVoucherService $voucherService) {}

    public function edit(BookingItem $bookingItem)
    {
        return redirect()
            ->route('bookings.edit', $bookingItem->booking_id)
            ->with('info', ui_phrase('Voucher management is available in Edit Booking page.'));
    }

    public function generate(BookingItem $bookingItem)
    {
        $this->authorizeBookingMutation($bookingItem);
        $bookingItem->loadMissing('voucher');
        $wasReplacement = (string) ($bookingItem->voucher?->status ?? '') === BookingItemVoucher::STATUS_CANCELLED;
        $voucher = $this->voucherService->generateOrRefresh($bookingItem);
        $wasCreated = $voucher->wasRecentlyCreated;

        if ($wasCreated || $wasReplacement) {
            $bookingItem->booking?->logActivity(
                $wasReplacement ? 'voucher.replacement_generated' : 'voucher.generated',
                $bookingItem->booking,
                [
                    'booking_item_id' => (int) $bookingItem->id,
                    'voucher_number' => (string) ($voucher->voucher_number ?? ''),
                    'status' => (string) ($voucher->status ?? ''),
                    'revision_number' => (int) ($voucher->revision_number ?? 1),
                    'replaced_cancelled_voucher' => $wasReplacement,
                ]
            );
        }

        $message = $wasReplacement
            ? 'Replacement voucher generated successfully: :number'
            : ($wasCreated
                ? 'Voucher generated successfully: :number'
                : 'An active voucher already exists: :number');

        return redirect()
            ->route('bookings.edit', $bookingItem->booking_id)
            ->with('success', ui_phrase($message, ['number' => $voucher->voucher_number]));
    }

    public function upsert(Request $request, BookingItem $bookingItem)
    {
        $this->authorizeBookingMutation($bookingItem);

        $validated = $request->validate([
            'tour_name' => ['nullable', 'string', 'max:255'],
            'service_date' => ['nullable', 'date'],
            'service_time' => ['nullable', 'string', 'max:20'],
            'vendor_contact_name' => ['nullable', 'string', 'max:255'],
            'vendor_contact_phone' => ['nullable', 'string', 'max:100'],
            'vendor_contact_email' => ['nullable', 'email', 'max:255'],
            'confirmation_code' => ['nullable', 'string', 'max:255'],
        ]);

        $voucher = DB::transaction(function () use ($bookingItem, $validated): BookingItemVoucher {
            $lockedBookingItem = BookingItem::query()
                ->whereKey($bookingItem->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $booking = $lockedBookingItem->booking()->lockForUpdate()->firstOrFail();
            if ($booking->isLockedForChanges()) {
                throw ValidationException::withMessages([
                    'booking_item_id' => ui_phrase('This booking is finalized and cannot be changed.'),
                ]);
            }
            $this->voucherService->assertVoucherEligible($lockedBookingItem);

            $voucher = $lockedBookingItem->voucher()->lockForUpdate()->first();
            if (! $voucher) {
                throw ValidationException::withMessages([
                    'booking_item_id' => ui_phrase('Generate the voucher first before editing its details.'),
                ]);
            }
            if (in_array((string) $voucher->status, [BookingItemVoucher::STATUS_USED, BookingItemVoucher::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'booking_item_id' => ui_phrase('Used or cancelled vouchers cannot be edited.'),
                ]);
            }

            $voucher->fill($validated);
            $voucher->updated_by = auth()->id();
            $voucher->save();

            return $voucher;
        });

        $bookingItem->booking?->logActivity('voucher.updated', $bookingItem->booking, [
            'booking_item_id' => (int) $bookingItem->id,
            'voucher_number' => (string) ($voucher->voucher_number ?? ''),
            'status' => (string) ($voucher->status ?? ''),
            'revision_number' => (int) ($voucher->revision_number ?? 1),
        ]);

        return redirect()
            ->route('bookings.show', $bookingItem->booking_id)
            ->with('success', ui_phrase('Voucher details updated successfully.'));
    }

    public function reissue(BookingItem $bookingItem)
    {
        $this->authorizeBookingMutation($bookingItem);
        $voucher = $this->voucherService->reissue($bookingItem);
        $bookingItem->booking?->logActivity('voucher.reissued', $bookingItem->booking, [
            'booking_item_id' => (int) $bookingItem->id,
            'voucher_number' => (string) ($voucher->voucher_number ?? ''),
            'status' => (string) ($voucher->status ?? ''),
            'revision_number' => (int) ($voucher->revision_number ?? 1),
        ]);

        return redirect()
            ->route('bookings.show', $bookingItem->booking_id)
            ->with('success', ui_phrase('Voucher reissued successfully: :number', ['number' => $voucher->voucher_number]));
    }

    public function markSent(BookingItem $bookingItem)
    {
        $this->authorizeBookingMutation($bookingItem);
        $bookingItem->loadMissing(['booking', 'voucher']);
        $voucher = DB::transaction(function () use ($bookingItem) {
            $lockedItem = BookingItem::query()->whereKey($bookingItem->getKey())->lockForUpdate()->firstOrFail();
            $booking = $lockedItem->booking()->lockForUpdate()->firstOrFail();
            if ($booking->isLockedForChanges()) {
                throw ValidationException::withMessages([
                    'booking_item_id' => ui_phrase('This booking is finalized and cannot be changed.'),
                ]);
            }
            $voucher = $lockedItem->voucher()->lockForUpdate()->firstOrFail();
            $from = (string) $voucher->status;
            $to = BookingItemVoucher::STATUS_SENT_TO_VENDOR;
            if (! VoucherWorkflow::canTransition($from, $to)) {
                throw ValidationException::withMessages([
                    'booking_item_id' => ui_phrase('Voucher cannot be marked as sent from its current status.'),
                ]);
            }
            if ($from !== $to) {
                $voucher->status = $to;
                $voucher->updated_by = auth()->id();
                $voucher->save();
            }

            return $voucher;
        });

        $bookingItem->booking?->logActivity('voucher.sent_to_vendor', $bookingItem->booking, [
            'booking_item_id' => (int) $bookingItem->id,
            'voucher_number' => (string) $voucher->voucher_number,
            'status' => (string) $voucher->status,
        ]);

        return redirect()->route('bookings.show', $bookingItem->booking_id)
            ->with('success', ui_phrase('Voucher marked as sent successfully.'));
    }

    private function authorizeBookingMutation(BookingItem $bookingItem): void
    {
        $booking = $bookingItem->booking;

        abort_unless($booking, 404);
        $this->authorize('update', $booking);
    }

    public function pdf(BookingItem $bookingItem)
    {
        $bookingItem->load([
            'booking.quotation.inquiry.customer',
            'serviceable',
            'voucher',
            'latestBookingLog',
        ]);
        $bookingItem->loadMorph('serviceable', [
            Activity::class => ['vendor'],
            FoodBeverage::class => ['vendor'],
            IslandTransfer::class => ['vendor'],
            TransportUnit::class => ['vendor'],
            HotelRoom::class => ['hotel'],
        ]);
        $voucher = $bookingItem->voucher;
        if (! $voucher) {
            return redirect()
                ->route('bookings.show', $bookingItem->booking_id)
                ->with('error', ui_phrase('An active voucher is not available for this service.'));
        }

        $preview = $this->buildVoucherPreviewData($bookingItem, $voucher);

        $pdf = PDF::loadView('pdf.booking-item-voucher', [
            'bookingItem' => $bookingItem,
            'booking' => $bookingItem->booking,
            'quotation' => $bookingItem->booking?->quotation,
            'voucher' => $voucher,
            'isCancelledVoucher' => (string) $voucher->status === BookingItemVoucher::STATUS_CANCELLED,
            'preview' => $preview,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream($voucher->voucher_number.'.pdf');
    }

    private function buildVoucherPreviewData(BookingItem $bookingItem, BookingItemVoucher $voucher): array
    {
        $serviceable = $bookingItem->serviceable;
        $latestLog = $bookingItem->latestBookingLog;
        $booking = $bookingItem->booking;
        $quotation = $booking?->quotation;

        $orderNumber = trim((string) ($quotation?->order_number ?? ''));
        $customerModel = $quotation?->inquiry?->customer;
        $customerName = trim((string) ($customerModel?->name ?? ''));
        $agentName = trim((string) ($customerModel?->company_name ?? ''));
        $customerOrAgentName = $agentName !== '' ? $agentName : $customerName;
        $tourName = trim($orderNumber.' - '.$customerOrAgentName);
        if ($tourName === '-' || $tourName === '') {
            $tourName = trim((string) ($voucher->tour_name ?? '-'));
        }

        $vendorName = trim((string) ($latestLog?->vendor_provider_item_name ?? ''));
        if ($vendorName === '') {
            $vendorName = trim((string) ($voucher->vendor_contact_name ?? ''));
        }
        if ($vendorName === '') {
            $vendorName = trim((string) ($bookingItem->description ?? '-'));
        }

        $location = '-';
        if (! $latestLog) {
            if ($serviceable instanceof HotelRoom) {
                $location = trim(implode(', ', array_filter([
                    trim((string) ($serviceable->hotel?->address ?? '')),
                    trim((string) ($serviceable->hotel?->city ?? '')),
                    trim((string) ($serviceable->hotel?->province ?? '')),
                ])));
            } elseif (method_exists($serviceable, 'vendor')) {
                $vendor = $serviceable?->vendor;
                $location = trim((string) ($vendor?->location ?? ''));
                if ($location === '') {
                    $location = trim((string) ($vendor?->address ?? ''));
                }
            }
        }
        if ($location === '') {
            $location = '-';
        }

        $toContact = trim(implode(' | ', array_filter([
            trim((string) ($latestLog?->contact_channel ?? '')),
            trim((string) ($latestLog?->contact_value ?? '')),
        ])));
        if ($toContact === '' && ! $latestLog) {
            $parts = [];
            if ($serviceable instanceof HotelRoom) {
                $parts = array_values(array_filter([
                    trim((string) ($serviceable->hotel?->phone ?? '')),
                    trim((string) ($serviceable->hotel?->email ?? '')),
                ]));
            } elseif (method_exists($serviceable, 'vendor')) {
                $vendor = $serviceable?->vendor;
                $parts = array_values(array_filter([
                    trim((string) ($vendor?->contact_phone ?? '')),
                    trim((string) ($vendor?->contact_email ?? '')),
                    trim((string) ($vendor?->website ?? '')),
                ]));
            }
            $toContact = $parts !== [] ? implode(' | ', $parts) : '-';
        }

        $serviceDate = optional($latestLog?->service_date)->format('d-M-y')
            ?? optional($voucher->service_date)->format('d-M-y')
            ?? optional($booking?->travel_date)->format('d-M-y')
            ?? '-';
        $qty = (int) ($bookingItem->qty ?? 0);
        if ($latestLog) {
            $qty = max(0, (int) ($latestLog->pax_adult ?? 0)) + max(0, (int) ($latestLog->pax_child ?? 0));
        }
        // Keep the actual service name separate from provider booking details.
        // This makes the service unmistakable even when confirmation text differs.
        $serviceName = trim((string) (
            $serviceable instanceof HotelRoom
                ? ($serviceable->hotel?->name ?? '')
                : ($serviceable?->name ?? '')
        ));
        if ($serviceName === '') {
            $serviceName = trim((string) ($bookingItem->description ?? ''));
        }
        if ($serviceName === '') {
            $serviceName = trim((string) ($latestLog?->vendor_provider_item_name ?? ''));
        }

        $itemLabel = trim((string) ($latestLog?->vendor_provider_item_name ?? ''));
        if ($itemLabel === '' || $itemLabel === $serviceName) {
            $itemLabel = trim((string) ($bookingItem->description ?? ''));
        }
        if ($itemLabel === $serviceName) {
            $itemLabel = '';
        }

        $roomGuests = '';
        if ($serviceable instanceof HotelRoom) {
            $roomName = trim((string) ($serviceable->rooms ?? ''));
            $roomName = preg_replace('/^\\s*Day\\s+\\d+\\s*[-:]\\s*/i', '', $roomName) ?? $roomName;
            $roomGuests = trim(implode(' | ', array_filter([
                $roomName,
                $qty > 0 ? $qty.' '.ui_phrase('Guest') : '',
            ])));
        }
        $confirmation = trim((string) ($latestLog?->confirmation_number ?? ''));
        if ($confirmation === '') {
            $confirmation = trim((string) ($voucher->confirmation_code ?? '#'));
        }
        $contactedPerson = trim((string) ($latestLog?->contacted_person_name ?? '-'));

        return [
            'tour_name' => $tourName !== '' ? $tourName : '-',
            'vendor_name' => $vendorName !== '' ? $vendorName : '-',
            'to_location' => $location,
            'to_contact' => $toContact,
            'service_date' => $serviceDate,
            'service_name' => $serviceName !== '' ? $serviceName : '-',
            'item_label' => $itemLabel,
            'room_guests' => $roomGuests,
            'confirmation' => $confirmation !== '' ? $confirmation : '#',
            'qty' => $qty,
            'contacted_person' => $contactedPerson !== '' ? $contactedPerson : '-',
            'contact_channel' => trim((string) ($latestLog?->contact_channel ?? '-')) ?: '-',
            'contact_detail' => trim((string) ($latestLog?->contact_value ?? '-')) ?: '-',
            'issue_date' => optional($voucher->issued_at)->format('d-M-y') ?? now()->format('d-M-y'),
        ];
    }
}

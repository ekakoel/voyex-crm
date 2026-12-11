<?php

namespace App\Console\Commands;

use App\Models\BookingItem;
use App\Support\BookingServiceDateResolver;
use Illuminate\Console\Command;

class CompleteDueBookingServices extends Command
{
    protected $signature = 'bookings:complete-due-services';

    protected $description = 'Automatically complete booked services after their service date.';

    public function handle(): int
    {
        $today = now()->toDateString();
        $completed = 0;
        $ready = 0;

        BookingItem::query()
            ->with(['booking', 'quotationItem', 'latestBookingLog', 'voucher'])
            ->where('status', BookingItem::STATUS_BOOKED)
            ->whereHas('voucher', fn ($query) => $query->whereIn('status', [
                \App\Models\BookingItemVoucher::STATUS_GENERATED,
                \App\Models\BookingItemVoucher::STATUS_SENT_TO_VENDOR,
                \App\Models\BookingItemVoucher::STATUS_CONFIRMED_BY_VENDOR,
                \App\Models\BookingItemVoucher::STATUS_REISSUED,
                \App\Models\BookingItemVoucher::STATUS_USED,
            ]))
            ->whereHas('booking', fn ($query) => $query->whereNotIn('status', ['cancelled', 'closed']))
            ->whereDoesntHave('quotationItem', fn ($query) => $query->where('itinerary_item_type', 'manual'))
            ->where(function ($query): void {
                $query->whereIn('dispatch_status', [
                    BookingItem::DISPATCH_PENDING,
                    BookingItem::DISPATCH_READY,
                ])->orWhereNull('dispatch_status');
            })
            ->chunkById(200, function ($items) use ($today, &$completed, &$ready): void {
                foreach ($items as $item) {
                    $serviceDate = BookingServiceDateResolver::resolve(
                        $item->booking?->travel_date,
                        $item->day_number,
                        $item->service_date
                            ?? $item->latestBookingLog?->service_date
                            ?? $item->voucher?->service_date
                    );

                    if (! $serviceDate) {
                        continue;
                    }

                    if ($serviceDate->toDateString() < $today) {
                        $item->update([
                            'dispatch_status' => BookingItem::DISPATCH_COMPLETED,
                            'issue_note' => null,
                        ]);
                        $item->booking?->logActivity('operation.item_auto_completed', $item->booking, [
                            'booking_item_id' => $item->id,
                            'service_date' => $serviceDate->toDateString(),
                        ]);
                        $completed++;

                        continue;
                    }

                    if ((string) $item->dispatch_status !== BookingItem::DISPATCH_READY) {
                        $item->update([
                            'dispatch_status' => BookingItem::DISPATCH_READY,
                            'issue_note' => null,
                        ]);
                        $ready++;
                    }
                }
            });

        $this->info("Services marked ready: {$ready}; automatically completed: {$completed}.");

        return self::SUCCESS;
    }
}

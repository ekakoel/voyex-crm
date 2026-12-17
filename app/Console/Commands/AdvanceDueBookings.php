<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingReviewReminder;
use App\Services\Quotation\QuotationFollowUpNotificationService;
use App\Support\BookingTravelPeriod;
use App\Support\Workflow\BookingWorkflow;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class AdvanceDueBookings extends Command
{
    protected $signature = 'bookings:advance-due-lifecycle {--date= : Local date to evaluate (YYYY-MM-DD)} {--dry-run : Preview without changing bookings or sending reminders}';

    protected $description = 'Advance bookings on their travel dates and request post-trip review.';

    public function handle(QuotationFollowUpNotificationService $recipients): int
    {
        $timezone = (string) config('app.schedule_timezone', config('app.timezone'));
        $today = $this->option('date')
            ? Carbon::parse((string) $this->option('date'), $timezone)->startOfDay()
            : Carbon::now($timezone)->startOfDay();
        $started = 0;
        $review = 0;

        Booking::query()->with(['quotation.inquiry'])->whereNotIn('status', [BookingWorkflow::STATUS_CLOSED, BookingWorkflow::STATUS_CANCELLED])
            ->whereNotNull('travel_date')->chunkById(100, function ($bookings) use ($today, $timezone, $recipients, &$started, &$review): void {
                foreach ($bookings as $booking) {
                    $status = BookingWorkflow::normalizeStatus((string) $booking->status);
                    $travelDate = Carbon::parse($booking->travel_date, $timezone)->startOfDay();

                    if ($status === BookingWorkflow::STATUS_READY_TO_OPERATE && $travelDate->lte($today)) {
                        if (! $this->option('dry-run')) {
                            $booking->update(['status' => BookingWorkflow::STATUS_IN_OPERATION]);
                            $booking->logActivity('operation.auto_started', $booking, ['travel_date' => $travelDate->toDateString()]);
                            $booking->quotation?->forceFill(['status' => 'in_operation'])->save();
                        }
                        $started++;
                        $status = BookingWorkflow::STATUS_IN_OPERATION;
                    }

                    if ($status !== BookingWorkflow::STATUS_IN_OPERATION) {
                        continue;
                    }

                    $duration = (int) ($booking->quotation?->duration_days ?? 0);
                    $reviewDueDate = BookingTravelPeriod::reviewDueDate($travelDate, $duration, $timezone);
                    if (! BookingTravelPeriod::isReviewDue($travelDate, $duration, $today, $timezone)) {
                        continue;
                    }

                    if (! $this->option('dry-run')) {
                        $booking->update(['status' => BookingWorkflow::STATUS_SERVICE_COMPLETED]);
                        $booking->logActivity('operation.auto_review_requested', $booking, [
                            'travel_date' => $travelDate->toDateString(),
                            'duration_days' => $duration,
                            'review_due_date' => $reviewDueDate?->toDateString(),
                        ]);
                        $booking->quotation?->forceFill(['status' => 'finalized'])->save();

                        $quotation = $booking->quotation;
                        $userId = $quotation ? $recipients->resolveNotificationUserId($quotation) : null;
                        $user = $userId ? User::query()->find($userId) : null;
                        if ($quotation && $userId) {
                            $recipients->createBookingReviewForBooking(
                                $booking,
                                'The travel period has ended. Review services, final invoice and payments before closing booking '.$booking->booking_number.'.',
                                $userId
                            );
                        }
                        if ($user && filled($user->email)) {
                            $user->notify(new BookingReviewReminder($booking));
                        }
                    }
                    $review++;
                }
            });

        $this->info($this->option('dry-run')
            ? "Bookings ready to start: {$started}; bookings ready for review: {$review}."
            : "Bookings started: {$started}; review reminders processed: {$review}.");

        return self::SUCCESS;
    }
}

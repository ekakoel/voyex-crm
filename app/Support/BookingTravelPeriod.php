<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class BookingTravelPeriod
{
    public static function reviewDueDate($travelDate, int $durationDays, ?string $timezone = null): ?Carbon
    {
        if (! $travelDate || $durationDays < 1) {
            return null;
        }

        return Carbon::parse($travelDate, $timezone)->startOfDay()->addDays($durationDays);
    }

    public static function isReviewDue($travelDate, int $durationDays, Carbon $today, ?string $timezone = null): bool
    {
        $dueDate = self::reviewDueDate($travelDate, $durationDays, $timezone);

        return $dueDate !== null && $dueDate->lt($today->copy()->startOfDay());
    }
}

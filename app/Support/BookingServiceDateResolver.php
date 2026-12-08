<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;
use Throwable;

class BookingServiceDateResolver
{
    public static function resolve(mixed $travelDate, mixed $dayNumber, mixed $fallbackDate = null): ?Carbon
    {
        $baseDate = self::parseDate($travelDate);
        $day = is_numeric($dayNumber) ? (int) $dayNumber : 0;

        if ($baseDate && $day > 0) {
            return $baseDate->copy()->addDays($day - 1);
        }

        return self::parseDate($fallbackDate) ?? $baseDate;
    }

    private static function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return $value instanceof DateTimeInterface
                ? Carbon::instance($value)->startOfDay()
                : Carbon::parse((string) $value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}

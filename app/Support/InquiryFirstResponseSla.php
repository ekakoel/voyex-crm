<?php

namespace App\Support;

use Carbon\CarbonInterface;

class InquiryFirstResponseSla
{
    public const TARGET_HOURS = 24;

    /**
     * Resolve the first-response SLA from inquiry creation and first outbound contact.
     *
     * @return array{due_at: CarbonInterface, status: string}
     */
    public static function assess(
        CarbonInterface $createdAt,
        ?CarbonInterface $firstResponseAt,
        CarbonInterface $now
    ): array {
        $dueAt = $createdAt->copy()->addHours(self::TARGET_HOURS);

        if ($firstResponseAt !== null) {
            $status = $firstResponseAt->lte($dueAt) ? 'on_time' : 'late';
        } else {
            $status = $now->greaterThanOrEqualTo($dueAt) ? 'overdue' : 'pending';
        }

        return [
            'due_at' => $dueAt,
            'status' => $status,
        ];
    }
}

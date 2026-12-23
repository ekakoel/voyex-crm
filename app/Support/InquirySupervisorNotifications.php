<?php

namespace App\Support;

class InquirySupervisorNotifications
{
    /**
     * Build actionable dashboard alerts from permission-scoped counts.
     *
     * @param array<string, int> $counts
     * @param array<string, string> $urls
     * @return array<int, array{key: string, count: int, url: string, tone: string}>
     */
    public static function build(array $counts, array $urls): array
    {
        $definitions = [
            'unattended_inquiries' => ['url' => 'inquiries', 'tone' => 'rose'],
            'overdue_inquiries' => ['url' => 'inquiries', 'tone' => 'rose'],
            'quotations_pending' => ['url' => 'quotations', 'tone' => 'amber'],
            'customer_followups_due' => ['url' => 'inquiries', 'tone' => 'sky'],
            'overdue_followups' => ['url' => 'inquiries', 'tone' => 'rose'],
        ];

        $notifications = [];

        foreach ($definitions as $key => $definition) {
            $count = max(0, (int) ($counts[$key] ?? 0));
            $url = $urls[$definition['url']] ?? '';

            if ($count === 0 || $url === '') {
                continue;
            }

            $notifications[] = [
                'key' => $key,
                'count' => $count,
                'url' => $url,
                'tone' => $definition['tone'],
            ];
        }

        return $notifications;
    }
}

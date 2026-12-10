<?php

namespace App\Support\Workflow;

class BookingWorkflow
{
    public const STATUS_CREATED = 'created';

    public const STATUS_READY_TO_OPERATE = 'ready_to_operate';

    public const STATUS_IN_OPERATION = 'in_operation';

    public const STATUS_SERVICE_COMPLETED = 'service_completed';

    public const STATUS_RECONCILIATION = 'reconciliation';

    public const STATUS_INVOICED = 'invoiced';

    public const STATUS_SETTLED = 'completed_settled';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Canonical lifecycle statuses. Every new transition must use one of these.
     */
    public const LEGACY_STATUS_MAP = [
        'vendor_confirmation' => self::STATUS_CREATED,
        'voucher_preparation' => self::STATUS_CREATED,
        'pending_confirmation' => self::STATUS_CREATED,
        'confirmed' => self::STATUS_READY_TO_OPERATE,
        'awaiting_dp' => self::STATUS_READY_TO_OPERATE,
        'dp_received' => self::STATUS_READY_TO_OPERATE,
        'awaiting_balance' => self::STATUS_READY_TO_OPERATE,
        'completed_unsettled' => self::STATUS_INVOICED,
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_CREATED,
            self::STATUS_READY_TO_OPERATE,
            self::STATUS_IN_OPERATION,
            self::STATUS_SERVICE_COMPLETED,
            self::STATUS_RECONCILIATION,
            self::STATUS_INVOICED,
            self::STATUS_SETTLED,
            self::STATUS_CLOSED,
            self::STATUS_CANCELLED,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function legacyStatuses(): array
    {
        return array_keys(self::LEGACY_STATUS_MAP);
    }

    /**
     * Statuses that still represent an active booking, including legacy rows.
     *
     * @return array<int, string>
     */
    public static function activeStatuses(): array
    {
        return array_values(array_diff(
            array_merge(self::statuses(), self::legacyStatuses()),
            [self::STATUS_CLOSED, self::STATUS_CANCELLED]
        ));
    }

    public static function normalizeStatus(?string $status): string
    {
        $normalized = strtolower(trim((string) $status));
        if ($normalized === '') {
            return self::STATUS_CREATED;
        }

        $mapped = self::LEGACY_STATUS_MAP[$normalized] ?? $normalized;

        return in_array($mapped, self::statuses(), true) ? $mapped : self::STATUS_CREATED;
    }

    public static function isLegacyStatus(?string $status): bool
    {
        return array_key_exists(strtolower(trim((string) $status)), self::LEGACY_STATUS_MAP);
    }

    public static function editableStatuses(): array
    {
        return array_values(array_diff(self::statuses(), self::lockedStatuses()));
    }

    public static function lockedStatuses(): array
    {
        return [self::STATUS_CLOSED, self::STATUS_CANCELLED];
    }

    public static function canTransition(string $from, string $to): bool
    {
        $from = self::normalizeStatus($from);
        $to = self::normalizeStatus($to);

        if ($from === $to) {
            return true;
        }

        return in_array($to, self::nextStatuses($from), true);
    }

    /**
     * @return array<int, string>
     */
    public static function nextStatuses(string $from): array
    {
        $map = [
            self::STATUS_CREATED => [self::STATUS_READY_TO_OPERATE, self::STATUS_CANCELLED],
            self::STATUS_READY_TO_OPERATE => [self::STATUS_IN_OPERATION, self::STATUS_CANCELLED],
            self::STATUS_IN_OPERATION => [self::STATUS_SERVICE_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_SERVICE_COMPLETED => [self::STATUS_RECONCILIATION, self::STATUS_CANCELLED],
            self::STATUS_RECONCILIATION => [self::STATUS_INVOICED, self::STATUS_CANCELLED],
            self::STATUS_INVOICED => [self::STATUS_SETTLED, self::STATUS_CANCELLED],
            self::STATUS_SETTLED => [self::STATUS_CLOSED],
        ];

        return $map[self::normalizeStatus($from)] ?? [];
    }

    /**
     * Pipeline tabs used by the booking index. Legacy statuses are grouped into
     * their closest canonical stage so no historical record becomes invisible.
     *
     * @return array<string, array<int, string>>
     */
    public static function stageGroups(): array
    {
        return [
            'needs_confirmation' => [
                self::STATUS_CREATED,
                'vendor_confirmation',
                'voucher_preparation',
                'pending_confirmation',
            ],
            'ready_to_operate' => [
                self::STATUS_READY_TO_OPERATE,
                'confirmed',
                'awaiting_dp',
                'dp_received',
                'awaiting_balance',
            ],
            'in_operation' => [self::STATUS_IN_OPERATION],
            'reconciliation' => [self::STATUS_SERVICE_COMPLETED, self::STATUS_RECONCILIATION],
            'invoiced' => [self::STATUS_INVOICED, 'completed_unsettled'],
            'completed' => [self::STATUS_SETTLED, self::STATUS_CLOSED],
            'cancelled' => [self::STATUS_CANCELLED],
        ];
    }

    public static function stageLabels(): array
    {
        return [
            'needs_confirmation' => 'Booking Preparation',
            'ready_to_operate' => 'Ready to Operate',
            'in_operation' => 'In Operation',
            'reconciliation' => 'Reconciliation',
            'invoiced' => 'Invoiced',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    }

    public static function stageForStatus(?string $status): string
    {
        $normalized = strtolower(trim((string) $status));
        if ($normalized === '') {
            return 'needs_confirmation';
        }

        foreach (self::stageGroups() as $stage => $statuses) {
            if (in_array($normalized, $statuses, true)) {
                return $stage;
            }
        }

        return 'needs_confirmation';
    }

    /**
     * Linear stepper used across booking screens.
     *
     * @return array<int, array{key: string, label: string}>
     */
    public static function stepperSteps(): array
    {
        return [
            ['key' => self::STATUS_CREATED, 'label' => 'Created'],
            ['key' => self::STATUS_READY_TO_OPERATE, 'label' => 'Ready to Operate'],
            ['key' => self::STATUS_IN_OPERATION, 'label' => 'In Operation'],
            ['key' => self::STATUS_SERVICE_COMPLETED, 'label' => 'Service Completed'],
            ['key' => self::STATUS_RECONCILIATION, 'label' => 'Reconciliation'],
            ['key' => self::STATUS_INVOICED, 'label' => 'Invoiced'],
            ['key' => self::STATUS_SETTLED, 'label' => 'Settled'],
            ['key' => self::STATUS_CLOSED, 'label' => 'Closed'],
        ];
    }

    public static function label(string $status): string
    {
        $normalized = self::normalizeStatus($status);

        return ucwords(str_replace('_', ' ', $normalized));
    }

    public static function color(string $status): string
    {
        $palette = [
            self::STATUS_CREATED => 'slate',
            self::STATUS_READY_TO_OPERATE => 'cyan',
            self::STATUS_IN_OPERATION => 'sky',
            self::STATUS_SERVICE_COMPLETED => 'emerald',
            self::STATUS_RECONCILIATION => 'violet',
            self::STATUS_INVOICED => 'teal',
            self::STATUS_SETTLED => 'amber',
            self::STATUS_CLOSED => 'emerald',
            self::STATUS_CANCELLED => 'rose',
        ];

        return $palette[self::normalizeStatus($status)] ?? 'slate';
    }
}

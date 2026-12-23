<?php

namespace App\Support;

use App\Models\Inquiry;
use Carbon\CarbonInterface;

class InquiryWorkflowClassifier
{
    private const UNPROCESSED_STATUSES = [
        'new_request',
        'need_customer_data',
        'registered',
    ];

    public static function classify(
        string $status,
        bool $hasQuotation,
        bool $unattended,
        ?CarbonInterface $deadline,
        CarbonInterface $now
    ): array {
        $isFinalized = in_array($status, Inquiry::TERMINAL_STATUSES, true);
        $isUnprocessed = ! $isFinalized
            && ! $hasQuotation
            && in_array($status, self::UNPROCESSED_STATUSES, true);
        $isOverdue = $deadline !== null && $deadline->copy()->startOfDay()->lt($now->copy()->startOfDay());

        $category = match (true) {
            $isFinalized => 'finalized',
            $isUnprocessed && $isOverdue => 'overdue_unprocessed',
            $isUnprocessed => 'new_unprocessed',
            $isOverdue => 'overdue_in_progress',
            default => 'in_progress',
        };

        return [
            'category' => $category,
            'is_unattended' => $unattended && ! $isFinalized,
            'is_overdue' => $isOverdue && ! $isFinalized,
        ];
    }

    public static function nextAction(
        string $status,
        ?string $quotationStatus,
        bool $hasQuotation,
        bool $isUnattended,
        bool $canProcess
    ): string {
        if (in_array($status, Inquiry::TERMINAL_STATUSES, true)) {
            return 'view_details';
        }

        if ($isUnattended) {
            return 'assign_inquiry';
        }

        if (! $hasQuotation) {
            return $canProcess ? 'continue_processing' : 'await_assignment';
        }

        return match ($quotationStatus) {
            'draft' => 'edit_quotation',
            'pending_validation', 'need_validation' => 'validate_quotation',
            'validated' => 'send_quotation',
            'sent' => 'follow_up_customer',
            'revision_requested' => 'start_revision',
            'approved' => 'generate_booking',
            'waiting_payment' => 'review_payment',
            'completed', 'lost', 'cancelled' => 'view_details',
            default => 'review_quotation',
        };
    }
}

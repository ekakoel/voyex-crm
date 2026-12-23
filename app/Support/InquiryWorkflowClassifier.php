<?php

namespace App\Support;

use App\Models\Inquiry;
use App\Support\Workflow\QuotationStatusNormalizer;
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
            return $canProcess ? 'assign_inquiry' : 'await_assignment';
        }

        if (! $hasQuotation) {
            if (! $canProcess) {
                return 'await_assignment';
            }

            return in_array($status, self::UNPROCESSED_STATUSES, true)
                ? 'start_processing'
                : 'continue_processing';
        }

        return match (QuotationStatusNormalizer::normalize($quotationStatus)) {
            'draft' => 'edit_quotation',
            'need_validation', 'need_revalidation' => 'validate_quotation',
            'ready_to_send' => 'send_quotation',
            'sent' => 'follow_up_customer',
            'revision_requested', 'under_revision' => 'start_revision',
            'approved' => 'generate_booking',
            'waiting_payment', 'invoiced' => 'review_payment',
            'completed', 'finalized', 'converted_to_booking', 'booking_in_progress', 'booking_issue', 'in_operation', 'operation_adjustment', 'lost', 'cancelled', 'rejected' => 'view_details',
            default => 'review_quotation',
        };
    }
}

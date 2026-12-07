<?php

namespace App\Support\Workflow;

use App\Enums\QuotationStatus;
use App\Models\Inquiry;

class InquiryWorkflow
{
    public static function statuses(): array
    {
        return Inquiry::STATUS_OPTIONS;
    }

    public static function editableStatuses(): array
    {
        return array_values(array_diff(self::statuses(), self::lockedStatuses()));
    }

    public static function lockedStatuses(): array
    {
        return Inquiry::TERMINAL_STATUSES;
    }

    public static function isTerminal(?string $status): bool
    {
        return in_array((string) $status, self::lockedStatuses(), true);
    }

    public static function inquiryStatusFromQuotationStatus(?string $quotationStatus): ?string
    {
        $status = QuotationStatus::normalize((string) $quotationStatus);

        return match ($status) {
            QuotationStatus::Draft->value,
            QuotationStatus::NeedValidation->value,
            QuotationStatus::PendingValidation->value,
            QuotationStatus::Validated->value,
            QuotationStatus::ReadyToSend->value => 'quotation_in_progress',
            QuotationStatus::Sent->value,
            QuotationStatus::Pending->value => 'quotation_sent',
            QuotationStatus::RevisionRequested->value,
            QuotationStatus::UnderRevision->value,
            QuotationStatus::NeedRevalidation->value,
            QuotationStatus::PendingRevalidation->value => 'under_negotiation',
            QuotationStatus::CustomerApproved->value,
            QuotationStatus::Approved->value => 'accepted',
            QuotationStatus::ConvertedToBooking->value,
            QuotationStatus::BookingCreated->value,
            QuotationStatus::BookingInProgress->value,
            QuotationStatus::BookingIssue->value,
            QuotationStatus::Invoiced->value,
            QuotationStatus::WaitingPayment->value,
            QuotationStatus::InOperation->value,
            QuotationStatus::OperationAdjustment->value,
            QuotationStatus::Finalized->value,
            QuotationStatus::Completed->value => Inquiry::FINAL_STATUS,
            QuotationStatus::Cancelled->value => 'cancelled',
            QuotationStatus::Rejected->value,
            QuotationStatus::Lost->value => 'lost',
            default => null,
        };
    }

    /**
     * Resolve the furthest inquiry stage represented by the linked quotation statuses.
     *
     * @param  iterable<int, string>  $quotationStatuses
     */
    public static function inquiryStatusFromQuotationStatuses(iterable $quotationStatuses): ?string
    {
        $resolvedStatuses = [];

        foreach ($quotationStatuses as $quotationStatus) {
            $inquiryStatus = self::inquiryStatusFromQuotationStatus((string) $quotationStatus);
            if ($inquiryStatus !== null) {
                $resolvedStatuses[$inquiryStatus] = true;
            }
        }

        foreach ([
            Inquiry::FINAL_STATUS,
            'accepted',
            'under_negotiation',
            'cancelled',
            'lost',
            'quotation_sent',
            'quotation_in_progress',
        ] as $status) {
            if (isset($resolvedStatuses[$status])) {
                return $status;
            }
        }

        return null;
    }

    public static function canTransition(string $from, string $to): bool
    {
        if (! in_array($from, self::statuses(), true) || ! in_array($to, self::statuses(), true)) {
            return false;
        }

        if ($from === $to) {
            return false;
        }

        $map = [
            'new_request' => ['need_customer_data', 'registered', 'cancelled'],
            'need_customer_data' => ['registered', 'cancelled'],
            'registered' => ['assigned', 'contacted', 'cancelled'],
            'assigned' => ['contacted', 'cancelled'],
            'contacted' => ['waiting_customer', 'qualified', 'unqualified', 'lost', 'cancelled'],
            'waiting_customer' => ['contacted', 'qualified', 'lost', 'expired', 'cancelled'],
            'qualified' => ['itinerary_in_progress', 'quotation_in_progress', 'cancelled'],
            'itinerary_in_progress' => ['quotation_in_progress', 'cancelled'],
            'quotation_in_progress' => ['quotation_sent', 'under_negotiation', 'cancelled'],
            'quotation_sent' => ['under_negotiation', 'accepted', 'lost', 'expired', 'cancelled'],
            'under_negotiation' => ['quotation_sent', 'accepted', 'lost', 'expired', 'cancelled'],
            'accepted' => ['converted_to_booking', 'cancelled'],
        ];

        return in_array($to, $map[$from] ?? [], true);
    }

    public static function label(string $status): string
    {
        return self::humanize($status);
    }

    public static function color(string $status): string
    {
        $palette = [
            'new_request' => 'blue',
            'need_customer_data' => 'amber',
            'waiting_customer' => 'amber',
            'qualified' => 'sky',
            'accepted' => 'emerald',
            'converted_to_booking' => 'violet',
            'lost' => 'rose',
            'cancelled' => 'rose',
            'expired' => 'rose',
            'unqualified' => 'rose',
        ];

        return $palette[$status] ?? 'slate';
    }

    private static function humanize(string $value): string
    {
        return ucwords(str_replace('_', ' ', $value));
    }
}

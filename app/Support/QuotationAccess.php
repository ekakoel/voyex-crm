<?php

namespace App\Support;

use App\Models\Quotation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class QuotationAccess
{
    public static function hasFullAccess(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasRole('Administrator');
    }

    public static function userCanAccess(User $user, Quotation $quotation): bool
    {
        if (self::hasFullAccess($user)) {
            return true;
        }

        $userId = (int) $user->id;

        if ((int) ($quotation->created_by ?? 0) === $userId) {
            return true;
        }

        if (Schema::hasColumn($quotation->getTable(), 'handled_by')) {
            $quotationHandler = (int) ($quotation->handled_by ?? 0);
            if ($quotationHandler > 0) {
                return $quotationHandler === $userId;
            }
        }

        $inquiry = $quotation->relationLoaded('inquiry')
            ? $quotation->inquiry
            : $quotation->inquiry()->first();

        if (! $inquiry) {
            return false;
        }

        $inquiryTable = $inquiry->getTable();

        if (Schema::hasColumn($inquiryTable, 'handled_by')) {
            $inquiryHandler = (int) ($inquiry->handled_by ?? 0);
            if ($inquiryHandler > 0) {
                return $inquiryHandler === $userId;
            }
        }

        if (Schema::hasColumn($inquiryTable, 'assigned_to')) {
            $assignee = (int) ($inquiry->assigned_to ?? 0);
            if ($assignee > 0) {
                return $assignee === $userId;
            }
        }

        return Schema::hasColumn($inquiryTable, 'created_by')
            && (int) ($inquiry->created_by ?? 0) === $userId;
    }

    public static function scopeForUser(Builder $query, User $user): Builder
    {
        if (self::hasFullAccess($user)) {
            return $query;
        }

        $userId = (int) $user->id;
        $quotationHasHandler = Schema::hasColumn('quotations', 'handled_by');
        $inquiryHasHandler = Schema::hasColumn('inquiries', 'handled_by');
        $inquiryHasAssignee = Schema::hasColumn('inquiries', 'assigned_to');
        $inquiryHasCreator = Schema::hasColumn('inquiries', 'created_by');

        return $query->where(function (Builder $outer) use (
            $userId,
            $quotationHasHandler,
            $inquiryHasHandler,
            $inquiryHasAssignee,
            $inquiryHasCreator
        ): void {
            $outer->where('quotations.created_by', $userId);

            if ($quotationHasHandler) {
                $outer->orWhere(function (Builder $query) use ($userId): void {
                    $query->where('quotations.handled_by', '>', 0)
                        ->where('quotations.handled_by', $userId);
                });
            }

            if ($inquiryHasHandler) {
                $outer->orWhere(function (Builder $query) use ($userId, $quotationHasHandler): void {
                    self::whereQuotationHasNoHandler($query, $quotationHasHandler);

                    $query->whereHas('inquiry', function (Builder $inquiry) use ($userId): void {
                        $inquiry->where('inquiries.handled_by', '>', 0)
                            ->where('inquiries.handled_by', $userId);
                    });
                });
            }

            if ($inquiryHasAssignee) {
                $outer->orWhere(function (Builder $query) use (
                    $userId,
                    $quotationHasHandler,
                    $inquiryHasHandler
                ): void {
                    self::whereQuotationHasNoHandler($query, $quotationHasHandler);

                    $query->whereHas('inquiry', function (Builder $inquiry) use ($userId, $inquiryHasHandler): void {
                        self::whereInquiryHasNoHandler($inquiry, $inquiryHasHandler);

                        $inquiry->where('inquiries.assigned_to', '>', 0)
                            ->where('inquiries.assigned_to', $userId);
                    });
                });
            }

            if ($inquiryHasCreator) {
                $outer->orWhere(function (Builder $query) use (
                    $userId,
                    $quotationHasHandler,
                    $inquiryHasHandler,
                    $inquiryHasAssignee
                ): void {
                    self::whereQuotationHasNoHandler($query, $quotationHasHandler);

                    $query->whereHas('inquiry', function (Builder $inquiry) use (
                        $userId,
                        $inquiryHasHandler,
                        $inquiryHasAssignee
                    ): void {
                        self::whereInquiryHasNoHandler($inquiry, $inquiryHasHandler);

                        if ($inquiryHasAssignee) {
                            $inquiry->where(function (Builder $inner): void {
                                $inner->whereNull('inquiries.assigned_to')
                                    ->orWhere('inquiries.assigned_to', '<=', 0);
                            });
                        }

                        $inquiry->where('inquiries.created_by', $userId);
                    });
                });
            }
        });
    }

    private static function whereQuotationHasNoHandler(Builder $query, bool $hasHandlerColumn): void
    {
        if (! $hasHandlerColumn) {
            return;
        }

        $query->where(function (Builder $inner): void {
            $inner->whereNull('quotations.handled_by')
                ->orWhere('quotations.handled_by', '<=', 0);
        });
    }

    private static function whereInquiryHasNoHandler(Builder $query, bool $hasHandlerColumn): void
    {
        if (! $hasHandlerColumn) {
            return;
        }

        $query->where(function (Builder $inner): void {
            $inner->whereNull('inquiries.handled_by')
                ->orWhere('inquiries.handled_by', '<=', 0);
        });
    }
}

<?php

namespace App\Support;

use App\Models\Inquiry;
use App\Models\User;

class InquiryProcessingAccess
{
    public static function handlerId(Inquiry $inquiry): int
    {
        $handlerId = (int) ($inquiry->handled_by ?? 0);

        return $handlerId > 0 ? $handlerId : (int) ($inquiry->assigned_to ?? 0);
    }

    public static function isAssignedTo(Inquiry $inquiry, User $user): bool
    {
        $handlerId = self::handlerId($inquiry);

        return $handlerId > 0 && $handlerId === (int) $user->id;
    }
}

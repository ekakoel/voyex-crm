<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InquiryHandlerClaimService
{
    public function claim(int $inquiryId, User $user): Inquiry
    {
        if (! $user->hasAnyRole(['Reservation', 'Manager', 'Director'])) {
            throw ValidationException::withMessages([
                'inquiry' => ui_phrase('Only reservation, manager, or director can handle inquiry.'),
            ]);
        }

        return DB::transaction(function () use ($inquiryId, $user): Inquiry {
            $inquiry = Inquiry::query()
                ->whereKey($inquiryId)
                ->lockForUpdate()
                ->first();

            if (! $inquiry) {
                throw ValidationException::withMessages([
                    'inquiry' => ui_phrase('Selected inquiry was not found or is inactive.'),
                ]);
            }

            if ($inquiry->isFinal()) {
                throw ValidationException::withMessages([
                    'inquiry' => ui_phrase('A completed inquiry cannot be claimed.'),
                ]);
            }

            $handlerId = (int) ($inquiry->handled_by ?? $inquiry->assigned_to ?? 0);
            if ($handlerId > 0 && $handlerId !== (int) $user->id) {
                throw ValidationException::withMessages([
                    'inquiry' => ui_phrase('Inquiry is already handled by another user.'),
                ]);
            }

            if ($handlerId <= 0) {
                $inquiry->forceFill([
                    'handled_by' => (int) $user->id,
                    'assigned_to' => (int) $user->id,
                ])->save();

                $inquiry->refresh();
            }

            return $inquiry;
        }, 3);
    }
}

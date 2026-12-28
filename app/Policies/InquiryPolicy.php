<?php

namespace App\Policies;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Support\Facades\Schema;

class InquiryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('module.inquiries.access');
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $user->can('module.inquiries.access');
    }

    public function create(User $user): bool
    {
        if ($this->hasFullAccess($user)) {
            return true;
        }

        return $user->can('module.inquiries.create');
    }

    public function update(User $user, Inquiry $inquiry): bool
    {
        if (! $user->can('module.inquiries.update')) {
            return false;
        }
        if (! $inquiry->isCreator($user)) {
            return false;
        }
        if ($inquiry->isFinal()) {
            return false;
        }
        if ($inquiry->hasLinkedQuotation()) {
            return false;
        }

        return true;
    }

    public function delete(User $user, Inquiry $inquiry): bool
    {
        if (! $user->can('module.inquiries.delete')) {
            return false;
        }
        if (! $inquiry->isCreator($user)) {
            return false;
        }
        if ($inquiry->isFinal()) {
            return false;
        }

        return true;
    }

    public function reassign(User $user, Inquiry $inquiry): bool
    {
        if ($this->hasFullAccess($user)) {
            return true;
        }
        if (! $user->can('module.inquiries.update')) {
            return false;
        }

        return $user->hasAnyRole(['Manager', 'Director']);
    }

    public function setDeadline(User $user, Inquiry $inquiry): bool
    {
        return $user->hasAnyRole(['Manager', 'Director', 'Administrator'])
            && $user->can('inquiries.set-deadline')
            && ! $inquiry->isFinal()
            && ! $inquiry->hasLinkedQuotation();
    }

    public function claim(User $user, Inquiry $inquiry): bool
    {
        return $user->can('module.inquiries.access')
            && $user->can('module.inquiries.update')
            && $user->hasAnyRole(['Reservation', 'Manager', 'Director'])
            && ! $inquiry->isFinal()
            && ($this->isUnassigned($inquiry) || $this->isInquiryHandler($user, $inquiry));
    }

    public function restore(User $user, Inquiry $inquiry): bool
    {
        if (! $user->can('module.inquiries.delete')) {
            return false;
        }

        return $inquiry->isCreator($user);
    }

    public function forceDelete(User $user, Inquiry $inquiry): bool
    {
        if ($this->hasFullAccess($user)) {
            return true;
        }

        return false;
    }

    private function hasFullAccess(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasRole('Administrator');
    }

    private function isInquiryHandler(User $user, Inquiry $inquiry): bool
    {
        $handlerId = null;
        if (Schema::hasColumn($inquiry->getTable(), 'handled_by')) {
            $handlerId = (int) ($inquiry->handled_by ?? 0);
        }
        if (Schema::hasColumn($inquiry->getTable(), 'assigned_to')) {
            if (! $handlerId) {
                $handlerId = (int) ($inquiry->assigned_to ?? 0);
            }
        }
        if (! $handlerId && Schema::hasColumn($inquiry->getTable(), 'created_by')) {
            $handlerId = (int) ($inquiry->created_by ?? 0);
        }

        return $handlerId > 0 && $handlerId === (int) $user->id;
    }

    private function isUnassigned(Inquiry $inquiry): bool
    {
        return (int) ($inquiry->handled_by ?? 0) <= 0
            && (int) ($inquiry->assigned_to ?? 0) <= 0;
    }
}

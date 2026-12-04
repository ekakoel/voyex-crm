<?php

namespace App\Policies;

use App\Models\Quotation;
use App\Models\QuotationGuest;
use App\Models\User;
use App\Support\QuotationAccess;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuotationGuestPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('module.customer_management.read');
    }

    public function view(User $user, QuotationGuest $guest): bool
    {
        return $user->can('module.customer_management.read')
            && $this->canAccessGuestQuotation($user, $guest);
    }

    public function createAny(User $user): bool
    {
        return $user->can('module.customer_management.create');
    }

    public function create(User $user, Quotation $quotation): bool
    {
        return $user->can('module.customer_management.create')
            && QuotationAccess::userCanAccess($user, $quotation);
    }

    public function update(User $user, QuotationGuest $guest): bool
    {
        return $user->can('module.customer_management.update')
            && $this->canAccessGuestQuotation($user, $guest);
    }

    public function delete(User $user, QuotationGuest $guest): bool
    {
        return $user->can('module.customer_management.delete')
            && $this->canAccessGuestQuotation($user, $guest);
    }

    private function canAccessGuestQuotation(User $user, QuotationGuest $guest): bool
    {
        $quotation = $guest->relationLoaded('quotation')
            ? $guest->quotation
            : $guest->quotation()->first();

        return $quotation instanceof Quotation
            && QuotationAccess::userCanAccess($user, $quotation);
    }
}

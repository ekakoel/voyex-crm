<?php

namespace App\Policies;

use App\Models\Itinerary;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ItineraryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('module.itineraries.access');
    }

    public function view(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.access')) {
            return false;
        }

        // Published itineraries are viewable by all with access
        if ($itinerary->isPublished()) {
            return true;
        }

        // Creator can always view
        if ($itinerary->created_by === $user->id) {
            return true;
        }

        // Super admin can view all
        if ($user->isSuperAdmin() || $user->hasRole('Super Admin')) {
            return true;
        }

        // Admin can view all
        if ($user->hasRole('Administrator')) {
            return true;
        }

        // Managers can view team itineraries
        if ($user->hasRole('Manager') && $itinerary->creator?->team_id === $user->team_id) {
            return true;
        }

        // Directors can view all
        if ($user->hasRole('Director')) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('module.itineraries.create');
    }

    public function update(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.update')) {
            return false;
        }

        // Super admin can edit all
        if ($user->isSuperAdmin() || $user->hasRole('Super Admin')) {
            return true;
        }

        // Admin can edit all
        if ($user->hasRole('Administrator')) {
            return true;
        }

        // Cannot edit final or archived
        if ($itinerary->isFinal() || $itinerary->status === Itinerary::STATUS_ARCHIVED) {
            return false;
        }

        // Creator can edit drafts and in_review
        if ($itinerary->created_by === $user->id) {
            return in_array($itinerary->status, [
                Itinerary::STATUS_DRAFT,
                Itinerary::STATUS_IN_REVIEW,
            ], true);
        }

        // Managers can edit team drafts
        if ($user->hasRole('Manager') && $itinerary->creator?->team_id === $user->team_id) {
            return in_array($itinerary->status, [
                Itinerary::STATUS_DRAFT,
                Itinerary::STATUS_IN_REVIEW,
            ], true);
        }

        // Directors can edit non-final
        if ($user->hasRole('Director')) {
            return ! $itinerary->isFinal() && $itinerary->status !== Itinerary::STATUS_ARCHIVED;
        }

        return false;
    }

    public function delete(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.delete')) {
            return false;
        }

        // Super admin can delete all
        if ($user->isSuperAdmin() || $user->hasRole('Super Admin')) {
            return true;
        }

        // Admin can delete all
        if ($user->hasRole('Administrator')) {
            return true;
        }

        // Cannot delete final or published
        if ($itinerary->isFinal() || $itinerary->isPublished()) {
            return false;
        }

        // Creator can delete own drafts
        if ($itinerary->created_by === $user->id) {
            return $itinerary->status === Itinerary::STATUS_DRAFT;
        }

        // Managers can delete team drafts
        if ($user->hasRole('Manager') && $itinerary->creator?->team_id === $user->team_id) {
            return $itinerary->status === Itinerary::STATUS_DRAFT;
        }

        // Directors can delete non-final
        if ($user->hasRole('Director')) {
            return ! $itinerary->isFinal() && $itinerary->status !== Itinerary::STATUS_PUBLISHED;
        }

        return false;
    }

    public function duplicate(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.create')) {
            return false;
        }

        return $this->view($user, $itinerary);
    }

    public function publish(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.update')) {
            return false;
        }

        if (! $itinerary->canBePublished()) {
            return false;
        }

        // Super admin, admin, director can publish
        if ($user->isSuperAdmin() || $user->hasRole(['Super Admin', 'Administrator', 'Director'])) {
            return true;
        }

        // Manager can publish team itineraries
        if ($user->hasRole('Manager') && $itinerary->creator?->team_id === $user->team_id) {
            return true;
        }

        // Creator can publish if approved
        if ($itinerary->created_by === $user->id) {
            return $itinerary->status === Itinerary::STATUS_APPROVED;
        }

        return false;
    }

    public function unpublish(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.update')) {
            return false;
        }

        if (! $itinerary->isPublished()) {
            return false;
        }

        // Same permissions as publish
        return $this->publish($user, $itinerary);
    }

    public function approve(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.update')) {
            return false;
        }

        if ($itinerary->status !== Itinerary::STATUS_IN_REVIEW) {
            return false;
        }

        // Super admin, admin, director can approve
        if ($user->isSuperAdmin() || $user->hasRole(['Super Admin', 'Administrator', 'Director'])) {
            return true;
        }

        // Manager can approve team itineraries
        if ($user->hasRole('Manager') && $itinerary->creator?->team_id === $user->team_id) {
            return true;
        }

        return false;
    }

    public function requestReview(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.update')) {
            return false;
        }

        if ($itinerary->status !== Itinerary::STATUS_DRAFT) {
            return false;
        }

        // Creator can request review
        if ($itinerary->created_by === $user->id) {
            return true;
        }

        // Managers can request review for team
        if ($user->hasRole('Manager') && $itinerary->creator?->team_id === $user->team_id) {
            return true;
        }

        return false;
    }

    public function archive(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.delete')) {
            return false;
        }

        // Only super admin, admin, director can archive
        return $user->isSuperAdmin() || $user->hasRole(['Super Admin', 'Administrator', 'Director']);
    }

    public function restore(User $user, Itinerary $itinerary): bool
    {
        if (! $user->can('module.itineraries.delete')) {
            return false;
        }

        // Only super admin, admin, director can restore
        return $user->isSuperAdmin() || $user->hasRole(['Super Admin', 'Administrator', 'Director']);
    }
}

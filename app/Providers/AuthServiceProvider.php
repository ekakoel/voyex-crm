<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\FeatureAccess;
use App\Models\Inquiry;
use App\Models\Itinerary;
use App\Models\Quotation;
use App\Models\QuotationGuest;
use App\Policies\BookingPolicy;
use App\Policies\FeatureAccessPolicy;
use App\Policies\InquiryPolicy;
use App\Policies\ItineraryPolicy;
use App\Policies\QuotationGuestPolicy;
use App\Policies\QuotationPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Inquiry::class => InquiryPolicy::class,
        Itinerary::class => ItineraryPolicy::class,
        Quotation::class => QuotationPolicy::class,
        QuotationGuest::class => QuotationGuestPolicy::class,
        Booking::class => BookingPolicy::class,
        FeatureAccess::class => FeatureAccessPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, string $ability, array $arguments = []) {
            if (! $user || ! method_exists($user, 'isSuperAdmin') || ! $user->isSuperAdmin()) {
                return null;
            }

            if (($arguments[0] ?? null) instanceof Inquiry
                && in_array($ability, ['update', 'delete', 'restore', 'setDeadline'], true)) {
                return null;
            }

            return true;
        });
    }
}

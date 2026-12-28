<?php

namespace App\Support;

use Illuminate\Support\Str;

class PermissionDescriptionCatalog
{
    /** @var array<string, string> */
    private const DESCRIPTIONS = [
        'dashboard.superadmin.view' => 'Allows access to the Super Admin dashboard. When disabled, this dashboard is unavailable.',
        'dashboard.administrator.view' => 'Allows access to the Administrator dashboard. When disabled, this dashboard is unavailable.',
        'dashboard.manager.view' => 'Allows access to the Manager dashboard. When disabled, this dashboard is unavailable.',
        'dashboard.marketing.view' => 'Allows access to the Marketing dashboard. When disabled, this dashboard is unavailable.',
        'dashboard.reservation.view' => 'Allows access to the Reservation dashboard. When disabled, this dashboard is unavailable.',
        'dashboard.finance.view' => 'Allows access to the Finance dashboard. When disabled, this dashboard is unavailable.',
        'dashboard.director.view' => 'Allows access to the Director dashboard. When disabled, this dashboard is unavailable.',
        'dashboard.editor.view' => 'Allows access to the Editor dashboard. When disabled, this dashboard is unavailable.',
        'itineraries.manual_item_queue.view' => 'Allows the user to view the queue of manual itinerary items awaiting review. When disabled, the queue cannot be opened.',
        'itineraries.manual_item_queue.validate' => 'Allows the user to validate or reject manual itinerary items. When disabled, those review actions are unavailable.',
        'company_settings.manage' => 'Allows the user to change company-wide settings. When disabled, settings remain view-only or unavailable.',
        'quotations.approve' => 'Allows the user to approve quotations. When disabled, the user cannot approve them.',
        'quotations.reject' => 'Allows the user to reject quotations. When disabled, the user cannot reject them.',
        'quotations.validate' => 'Allows the user to validate quotation details. When disabled, validation actions are unavailable.',
        'quotations.set_pending' => 'Allows the user to move a quotation into pending review. When disabled, this status action is unavailable.',
        'quotations.set_final' => 'Allows the user to mark a quotation as final. When disabled, this status action is unavailable.',
        'quotations.global_discount' => 'Allows the user to apply a global discount to a quotation. When disabled, global discounts cannot be applied.',
        'inquiries.set-deadline' => 'Allows Managers and Directors to set or revise the internal Reservation quotation-response deadline before a quotation is linked. When disabled, the user cannot set or revise this deadline. It does not grant Inquiry CRUD, transaction approval, or status control.',
        'services.map.view' => 'Allows the user to open the service map. When disabled, the map is unavailable.',
        'superadmin.access_matrix.view' => 'Allows the user to view the system access matrix. When disabled, the matrix is unavailable.',
        'payments.view' => 'Allows the user to view payment records and details. When disabled, payment pages and data are unavailable.',
        'payments.create' => 'Allows the user to record a payment. When disabled, new payment records cannot be created.',
        'payments.confirm' => 'Allows the user to confirm a payment. When disabled, payment confirmation is unavailable.',
        'payments.reject' => 'Allows the user to reject a payment. When disabled, payment rejection is unavailable.',
        'payments.cancel' => 'Allows the user to cancel a payment. When disabled, payment cancellation is unavailable.',
        'bookings.operation.view' => 'Allows the user to view booking operations. When disabled, operational booking details are unavailable.',
        'bookings.operation.prepare' => 'Allows the user to prepare a booking for operation. When disabled, preparation actions are unavailable.',
        'bookings.operation.start' => 'Allows the user to start a booking operation. When disabled, operations cannot be started by this user.',
        'bookings.operation.complete' => 'Allows the user to mark a booking operation complete. When disabled, completion actions are unavailable.',
        'booking_adjustments.view' => 'Allows the user to view booking adjustments. When disabled, adjustment details are unavailable.',
        'booking_adjustments.create' => 'Allows the user to create booking adjustments. When disabled, new adjustments cannot be submitted.',
        'booking_adjustments.update' => 'Allows the user to edit booking adjustments. When disabled, existing adjustments cannot be changed.',
        'booking_adjustments.submit' => 'Allows the user to submit booking adjustments for review. When disabled, submission is unavailable.',
        'booking_adjustments.approve' => 'Allows the user to approve booking adjustments. When disabled, approvals are unavailable.',
        'booking_adjustments.reject' => 'Allows the user to reject booking adjustments. When disabled, rejection is unavailable.',
        'booking_adjustments.apply' => 'Allows the user to apply an approved booking adjustment. When disabled, adjustments cannot be applied.',
        'booking_adjustments.cancel' => 'Allows the user to cancel booking adjustments. When disabled, cancellation is unavailable.',
        'booking_settlements.view' => 'Allows the user to view booking settlements. When disabled, settlement details are unavailable.',
        'booking_settlements.review' => 'Allows the user to review booking settlements. When disabled, review actions are unavailable.',
        'booking_settlements.mark_settled' => 'Allows the user to mark a booking settlement as settled. When disabled, settlement status cannot be changed by this user.',
        'booking_settlements.close_booking' => 'Allows the user to close a booking from settlement workflow. When disabled, this close action is unavailable.',
        'locations.resolve_google_map' => 'Allows the user to resolve or verify locations using Google Maps. When disabled, this lookup action is unavailable.',
    ];

    public static function for(string $permissionName, ?string $permissionLabel = null, ?string $moduleName = null): string
    {
        if (isset(self::DESCRIPTIONS[$permissionName])) {
            return ui_phrase(self::DESCRIPTIONS[$permissionName]);
        }

        if (preg_match('/^module\.([a-z0-9_]+)\.(access|create|read|update|delete)$/', $permissionName, $matches)) {
            $module = $moduleName ?: Str::headline($matches[1]);
            $effects = [
                'access' => "Allows the user to open the {$module} module and its permitted pages. When disabled, module access is unavailable.",
                'create' => "Allows the user to create {$module} records. When disabled, new records cannot be created.",
                'read' => "Allows the user to view {$module} records. When disabled, record details cannot be viewed.",
                'update' => "Allows the user to edit {$module} records. When disabled, those records cannot be changed.",
                'delete' => "Allows the user to delete or deactivate {$module} records. When disabled, those actions are unavailable.",
            ];

            return ui_phrase($effects[$matches[2]]);
        }

        $label = trim((string) ($permissionLabel ?: Str::headline(str_replace('.', ' ', $permissionName))));

        return ui_phrase("Allows the user to use {$label}. When disabled, this permission-controlled action is unavailable.");
    }

    public static function hasExplicitDescription(string $permissionName): bool
    {
        return isset(self::DESCRIPTIONS[$permissionName]);
    }

    public static function hasDescription(string $permissionName): bool
    {
        return self::hasExplicitDescription($permissionName)
            || preg_match('/^module\.[a-z0-9_]+\.(access|create|read|update|delete)$/', $permissionName) === 1;
    }
}

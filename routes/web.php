<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
// ...existing code...
use App\Http\Controllers\Admin\AirportController as AdminAirportController;
use App\Http\Controllers\Admin\CurrencyController as AdminCurrencyController;
use App\Http\Controllers\Admin\DestinationController as AdminDestinationController;
use App\Http\Controllers\Admin\FoodBeverageController as AdminFoodBeverageController;
use App\Http\Controllers\Admin\HotelController as AdminHotelController;
use App\Http\Controllers\Admin\IslandTransferController as AdminIslandTransferController;
use App\Http\Controllers\Admin\ItineraryController as AdminItineraryController;
use App\Http\Controllers\Admin\LocationResolverController as AdminLocationResolverController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\ServiceMapController as AdminServiceMapController;
use App\Http\Controllers\Admin\TouristAttractionController as AdminTouristAttractionController;
use App\Http\Controllers\Admin\TransportController as AdminTransportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\Administrator\DashboardController as AdministratorDashboardController;
use App\Http\Controllers\BookingAdjustmentController;
use App\Http\Controllers\BookingReconciliationController;
use App\Http\Controllers\BookingSettlementController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Director\CompanySettingController as DirectorCompanySettingController;
use App\Http\Controllers\Director\DashboardController as DirectorDashboardController;
use App\Http\Controllers\Editor\DashboardController as EditorDashboardController;
use App\Http\Controllers\Finance\DashboardController as FinanceDashboardController;
use App\Http\Controllers\Finance\InvoiceController as FinanceInvoiceController;
use App\Http\Controllers\Finance\PaymentController as FinancePaymentController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Manager\DashboardController as ManagerDashboardController;
use App\Http\Controllers\Marketing\DashboardController as MarketingDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Reservation\DashboardController as ReservationDashboardController;
use App\Http\Controllers\Sales\CustomerImportController as SalesCustomerImportController;
use App\Http\Controllers\Sales\GuestController as SalesGuestController;
use App\Http\Controllers\Sales\InquiryController as SalesInquiryController;
use App\Http\Controllers\Sales\QuotationController as SalesQuotationController;
use App\Http\Controllers\Sales\QuotationCustomerResponseController as SalesQuotationCustomerResponseController;
use App\Http\Controllers\Sales\QuotationFollowUpController as SalesQuotationFollowUpController;
use App\Http\Controllers\Sales\QuotationFollowUpNotificationController as SalesQuotationFollowUpNotificationController;
use App\Http\Controllers\Sales\QuotationGuestController as SalesQuotationGuestController;
use App\Http\Controllers\Sales\QuotationValidationController as SalesQuotationValidationController;
use App\Http\Controllers\SuperAdmin\AccessMatrixController as SuperAdminAccessMatrixController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('auth.login');
});

Route::post('/locale', [LocaleController::class, 'set'])
    ->name('locale.set')
    ->middleware('auth');

if (app()->environment('local') && config('app.debug')) {
    Route::get('/debug-menu/{userId}', function ($userId) {
        $user = \App\Models\User::find($userId);

        if (! $user) {
            return 'User not found';
        }

        $composer = new \App\Http\View\SidebarComposer;

        // Get the filtered menu using reflection
        $reflection = new ReflectionClass($composer);
        $getMenuItems = $reflection->getMethod('getMenuItems');
        $getMenuItems->setAccessible(true);
        $filterMenuItems = $reflection->getMethod('filterMenuItems');
        $filterMenuItems->setAccessible(true);

        $items = $getMenuItems->invoke($composer);
        $filtered = $filterMenuItems->invoke($composer, $items, $user);

        $html = '<h2>User: '.$user->name.' | Roles: '.$user->getRoleNames()->join(', ').'</h2>';

        $html .= '<h3>Filtered Menu Items ('.count($filtered).' items):</h3>';
        $html .= "<table border='1' cellpadding='10'><tr><th>Title</th><th>Route</th><th>Route Exists</th></tr>";

        foreach ($filtered as $item) {
            $routeExists = Route::has($item['route']);
            $routeStatus = $routeExists ? "<span style='color:green;font-weight:bold'>YES</span>" : "<span style='color:red;font-weight:bold'>NO</span>";
            $html .= '<tr><td>'.$item['title'].'</td><td>'.$item['route'].'</td><td>'.$routeStatus.'</td></tr>';
        }

        $html .= '</table>';

        return $html;
    })->middleware(['auth', 'role:Super Admin']);
}

// This route acts as the gateway for role-based dashboard redirection
Route::get('/dashboard', DashboardRedirectController::class)->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/user-manual', fn () => view('manual.index'))->name('user-manual');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/theme', [ProfileController::class, 'updateTheme'])->name('profile.theme');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('location/resolve-google-map', [AdminLocationResolverController::class, 'resolve'])
        ->name('location.resolve-google-map');

    Route::prefix('superadmin')->name('superadmin.')->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])
            ->name('dashboard')
            ->middleware('permission:dashboard.superadmin.view');
        Route::get('/dashboard/trend', [SuperAdminDashboardController::class, 'trend'])
            ->name('dashboard.trend')
            ->middleware('permission:dashboard.superadmin.view');
        Route::get('/access-matrix', [SuperAdminAccessMatrixController::class, 'index'])
            ->name('access-matrix')
            ->middleware('permission:superadmin.access_matrix.view|dashboard.superadmin.view');
    });

    Route::get('company-settings', [DirectorCompanySettingController::class, 'edit'])
        ->name('company-settings.edit')
        ->middleware(['permission:company_settings.manage']);
    Route::patch('company-settings', [DirectorCompanySettingController::class, 'update'])
        ->name('company-settings.update')
        ->middleware(['permission:company_settings.manage']);

    // Shared modules (no role prefix), access controlled by module + permission
    Route::resource('customers',
        \App\Http\Controllers\Sales\CustomerController::class)
        ->except(['show'])
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
        ]);
    Route::patch('customers/{customer}/toggle-status', [\App\Http\Controllers\Sales\CustomerController::class, 'toggleStatus'])
        ->name('customers.toggle-status')
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
        ]);
    Route::get('customers/check-code', [\App\Http\Controllers\Sales\CustomerController::class, 'checkCode'])
        ->name('customers.check-code')
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
        ]);
    Route::get('customers/import', [SalesCustomerImportController::class, 'create'])
        ->name('customers.import')
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
        ]);
    Route::get('customers/import/template', [SalesCustomerImportController::class, 'template'])
        ->name('customers.import.template')
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
        ]);
    Route::post('customers/import/preview', [SalesCustomerImportController::class, 'preview'])
        ->name('customers.import.preview')
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
        ]);
    Route::post('customers/import', [SalesCustomerImportController::class, 'store'])
        ->name('customers.import.store')
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
        ]);

    Route::resource('guests', SalesGuestController::class)
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
        ]);
    Route::get('guests/{guest}/document', [SalesGuestController::class, 'document'])
        ->name('guests.document')
        ->middleware([
            'module:customer_management',
            'permission:module.customer_management.access',
            'module.permission:customer_management',
            'permission:module.customer_management.read',
        ]);

    Route::resource('inquiries', SalesInquiryController::class)
        ->middleware([
            'module:inquiries',
            'permission:module.inquiries.access',
            'module.permission:inquiries',
        ])->except(['destroy']);
    Route::patch('inquiries/{inquiry}/toggle-status', [SalesInquiryController::class, 'toggleStatus'])
        ->name('inquiries.toggle-status')
        ->middleware([
            'module:inquiries',
            'permission:module.inquiries.delete',
            'module.permission:inquiries',
        ]);
    Route::get('quotations/my', [SalesQuotationController::class, 'myQuotations'])
        ->name('quotations.my')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::resource('quotations', SalesQuotationController::class)
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::get('quotations/{quotation}/revise', [SalesQuotationController::class, 'edit'])
        ->name('quotations.revise')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/start-itinerary-revision', [SalesQuotationController::class, 'startItineraryRevision'])
        ->name('quotations.start-itinerary-revision')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::patch('quotations/{quotation}/toggle-status', [SalesQuotationController::class, 'toggleStatus'])
        ->name('quotations.toggle-status')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::get('quotations/itinerary-items/{itinerary}', [SalesQuotationController::class, 'itineraryItems'])
        ->name('quotations.itinerary-items')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module:itineraries',
            'permission:module.itineraries.access',
            'module.permission:itineraries',
        ]);
    Route::get('quotations/{quotation}/pdf', [SalesQuotationController::class, 'generatePDF'])
        ->name('quotations.pdf')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::get('quotations/export/csv', [SalesQuotationController::class, 'exportCsv'])
        ->name('quotations.export')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/approve', [SalesQuotationController::class, 'approve'])
        ->name('quotations.approve')
        ->middleware([
            'module:quotations',
            'permission:quotations.approve',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/mark-sent', [SalesQuotationController::class, 'markAsSent'])
        ->name('quotations.mark-sent')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/mark-customer-approved', [SalesQuotationController::class, 'markAsCustomerApproved'])
        ->name('quotations.mark-customer-approved')
        ->middleware([
            'module:quotations',
            'permission:quotations.approve',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/request-revision', [SalesQuotationController::class, 'requestRevision'])
        ->name('quotations.request-revision')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/cancel', [SalesQuotationController::class, 'cancel'])
        ->name('quotations.cancel')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/follow-ups', [SalesQuotationFollowUpController::class, 'store'])
        ->name('quotations.follow-ups.store')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/customer-responses', [SalesQuotationCustomerResponseController::class, 'store'])
        ->name('quotations.customer-responses.store')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/customer-responses/mark-selected-used-for-revision', [SalesQuotationCustomerResponseController::class, 'markSelectedUsedForRevision'])
        ->name('quotations.customer-responses.mark-selected-used-for-revision')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/items/{item}/cancel-free', [SalesQuotationController::class, 'cancelItemFree'])
        ->name('quotations.items.cancel-free')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/items/{item}/cancel-with-charge', [SalesQuotationController::class, 'cancelItemWithCharge'])
        ->name('quotations.items.cancel-with-charge')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/guests', [SalesQuotationGuestController::class, 'store'])
        ->name('quotations.guests.store')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::put('quotations/{quotation}/guests/{guest}', [SalesQuotationGuestController::class, 'update'])
        ->name('quotations.guests.update')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::delete('quotations/{quotation}/guests/{guest}', [SalesQuotationGuestController::class, 'destroy'])
        ->name('quotations.guests.destroy')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::get('quotations/{quotation}/guests/{guest}/document', [SalesQuotationGuestController::class, 'document'])
        ->name('quotations.guests.document')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::get('quotations/{quotation}/validate', [SalesQuotationValidationController::class, 'show'])
        ->name('quotations.validate.show')
        ->middleware([
            'module:quotations',
            'permission:quotations.validate',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::patch('quotations/{quotation}/validate/progress', [SalesQuotationValidationController::class, 'saveProgress'])
        ->name('quotations.validate.save-progress')
        ->middleware([
            'module:quotations',
            'permission:quotations.validate',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::patch('quotations/{quotation}/validate/items/{item}', [SalesQuotationValidationController::class, 'saveItem'])
        ->name('quotations.validate.save-item')
        ->middleware([
            'module:quotations',
            'permission:quotations.validate',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::get('quotations/{quotation}/validate/items/{item}/detail-json', [SalesQuotationValidationController::class, 'itemDetailJson'])
        ->name('quotations.validate.item-detail-json')
        ->middleware([
            'module:quotations',
            'permission:quotations.validate',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::patch('quotations/{quotation}/validate/items/{item}/contact', [SalesQuotationValidationController::class, 'updateItemContact'])
        ->name('quotations.validate.update-item-contact')
        ->middleware([
            'module:quotations',
            'permission:quotations.validate',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::patch('quotations/{quotation}/validate/selected', [SalesQuotationValidationController::class, 'validateSelected'])
        ->name('quotations.validate.validate-selected')
        ->middleware([
            'module:quotations',
            'permission:quotations.validate',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/validate/finalize', [SalesQuotationValidationController::class, 'finalize'])
        ->name('quotations.validate.finalize')
        ->middleware([
            'module:quotations',
            'permission:quotations.validate',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/reject', [SalesQuotationController::class, 'reject'])
        ->name('quotations.reject')
        ->middleware([
            'module:quotations',
            'permission:quotations.reject',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/set-pending', [SalesQuotationController::class, 'setPending'])
        ->name('quotations.set-pending')
        ->middleware([
            'module:quotations',
            'permission:quotations.set_pending',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotations/{quotation}/set-final', [SalesQuotationController::class, 'setFinal'])
        ->name('quotations.set-final')
        ->middleware([
            'module:quotations',
            'permission:quotations.set_final',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::patch('quotations/{quotation}/global-discount', [SalesQuotationController::class, 'updateGlobalDiscount'])
        ->name('quotations.global-discount')
        ->middleware([
            'module:quotations',
            'permission:quotations.global_discount',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::get('quotation-follow-up-notifications/poll', [SalesQuotationFollowUpNotificationController::class, 'poll'])
        ->name('quotation-follow-up-notifications.poll')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::post('quotation-follow-up-notifications/{notification}/read', [SalesQuotationFollowUpNotificationController::class, 'read'])
        ->name('quotation-follow-up-notifications.read')
        ->middleware([
            'module:quotations',
            'permission:module.quotations.access',
            'module.permission:quotations',
        ]);
    Route::get('itineraries/manual-item-notifications/poll', [AdminItineraryController::class, 'manualItemValidationNotifications'])
        ->name('itineraries.manual-item-notifications.poll')
        ->middleware([
            'module:item_validation_queue',
            'permission:itineraries.manual_item_queue.view',
        ]);
    Route::get('inquiries/attention-notifications/poll', [SalesInquiryController::class, 'attentionNotifications'])
        ->name('inquiries.attention-notifications.poll')
        ->middleware([
            'module:inquiries',
            'permission:module.inquiries.access',
            'module.permission:inquiries',
        ]);
    Route::get('inquiries/assignment-notifications/poll', [SalesInquiryController::class, 'assignmentNotifications'])
        ->name('inquiries.assignment-notifications.poll')
        ->middleware([
            'module:inquiries',
            'permission:module.inquiries.access',
            'module.permission:inquiries',
        ]);
    Route::get('itineraries/assignment-notifications/poll', [AdminItineraryController::class, 'assignmentNotifications'])
        ->name('itineraries.assignment-notifications.poll')
        ->middleware([
            'module:itineraries',
            'permission:module.itineraries.access',
            'module.permission:itineraries',
        ]);
    Route::post('notifications/read', [App\Http\Controllers\NotificationController::class, 'read'])
        ->name('notifications.read')
        ->middleware([
            'auth',
        ]);
    Route::get('itineraries/manual-item-validation-queue', [AdminItineraryController::class, 'manualItemValidationQueue'])
        ->name('itineraries.manual-item-validation-queue')
        ->middleware([
            'module:item_validation_queue',
            'permission:itineraries.manual_item_queue.view',
        ]);
    Route::patch('itineraries/manual-item-validation-queue/{activityLog}/validate', [AdminItineraryController::class, 'markManualItemValidated'])
        ->name('itineraries.manual-item-validation-queue.validate')
        ->middleware([
            'module:item_validation_queue',
            'permission:itineraries.manual_item_queue.validate',
        ]);
    // Admin routes group (no role prefix in route names)
    Route::group([], function () {
        Route::get('/administrator-dashboard', [AdministratorDashboardController::class, 'index'])
            ->name('dashboard.administrator')
            ->middleware(['permission:dashboard.administrator.view']);
        Route::get('/administrator-dashboard/widgets/{section}', [AdministratorDashboardController::class, 'widget'])
            ->name('dashboard.administrator.widget')
            ->middleware(['permission:dashboard.administrator.view']);
        Route::get('/services', [AdminServiceController::class, 'index'])
            ->name('services.index')
            ->middleware([
                'module:service_manager',
                'permission:module.service_manager.access',
                'module.permission:service_manager',
            ]);
        Route::get('/services/map', [AdminServiceMapController::class, 'index'])
            ->name('services.map')
            ->middleware([
                'module:service_manager',
                'permission:services.map.view',
            ]);
        Route::patch('/services/{module}/toggle', [AdminServiceController::class, 'toggle'])
            ->name('services.toggle')
            ->middleware([
                'module:service_manager',
                'permission:module.service_manager.access',
                'module.permission:service_manager',
            ]);
        Route::resource('users', AdminUserController::class)
            ->except(['show'])
            ->middleware([
                'module:user_manager',
                'permission:module.user_manager.access',
                'module.permission:user_manager',
                'block.superadmin.target:user',
            ]);
        Route::resource('roles', AdminRoleController::class)
            ->except(['show'])
            ->middleware([
                'module:role_manager',
                'permission:module.role_manager.access',
                'module.permission:role_manager',
            ]);
        Route::get('itineraries/destination-suggestions', [AdminItineraryController::class, 'destinationSuggestions'])
            ->name('itineraries.destination-suggestions')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::get('itineraries/activity-suggestions', [AdminItineraryController::class, 'activitySuggestions'])
            ->name('itineraries.activity-suggestions')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::post('itineraries/activity-suggestions', [AdminItineraryController::class, 'storeActivitySuggestion'])
            ->name('itineraries.activity-suggestions.store')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::get('itineraries/tourist-attraction-suggestions', [AdminItineraryController::class, 'touristAttractionSuggestions'])
            ->name('itineraries.tourist-attraction-suggestions')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::post('itineraries/tourist-attraction-suggestions', [AdminItineraryController::class, 'storeTouristAttractionSuggestion'])
            ->name('itineraries.tourist-attraction-suggestions.store')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::get('itineraries/food-beverage-suggestions', [AdminItineraryController::class, 'foodBeverageSuggestions'])
            ->name('itineraries.food-beverage-suggestions')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::post('itineraries/food-beverage-suggestions', [AdminItineraryController::class, 'storeFoodBeverageSuggestion'])
            ->name('itineraries.food-beverage-suggestions.store')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::resource('itineraries', AdminItineraryController::class)->except(['destroy'])
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::delete('itineraries/{itinerary}', [AdminItineraryController::class, 'destroy'])
            ->name('itineraries.destroy')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::post('itineraries/{itinerary}/duplicate', [AdminItineraryController::class, 'duplicate'])
            ->name('itineraries.duplicate')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::get('itineraries/{itinerary}/pdf', [AdminItineraryController::class, 'generatePdf'])
            ->name('itineraries.pdf')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.access',
                'module.permission:itineraries',
            ]);
        Route::patch('itineraries/{itinerary}/publish', [AdminItineraryController::class, 'publish'])
            ->name('itineraries.publish')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.update',
                'module.permission:itineraries',
            ]);
        Route::patch('itineraries/{itinerary}/unpublish', [AdminItineraryController::class, 'unpublish'])
            ->name('itineraries.unpublish')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.update',
                'module.permission:itineraries',
            ]);
        Route::patch('itineraries/{itinerary}/approve', [AdminItineraryController::class, 'approve'])
            ->name('itineraries.approve')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.update',
                'module.permission:itineraries',
            ]);
        Route::patch('itineraries/{itinerary}/request-review', [AdminItineraryController::class, 'requestReview'])
            ->name('itineraries.request-review')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.update',
                'module.permission:itineraries',
            ]);
        Route::patch('itineraries/{itinerary}/archive', [AdminItineraryController::class, 'archive'])
            ->name('itineraries.archive')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.delete',
                'module.permission:itineraries',
            ]);
        Route::patch('itineraries/{itinerary}/restore', [AdminItineraryController::class, 'restore'])
            ->name('itineraries.restore')
            ->middleware([
                'module:itineraries',
                'permission:module.itineraries.delete',
                'module.permission:itineraries',
            ]);
        Route::resource('tourist-attractions', AdminTouristAttractionController::class)
            ->except(['show'])
            ->middleware([
                'module:tourist_attractions',
                'permission:module.tourist_attractions.access',
                'module.permission:tourist_attractions',
            ]);
        Route::patch('tourist-attractions/{tourist_attraction}/toggle-status', [AdminTouristAttractionController::class, 'toggleStatus'])
            ->name('tourist-attractions.toggle-status')
            ->middleware([
                'module:tourist_attractions',
                'permission:module.tourist_attractions.access',
                'module.permission:tourist_attractions',
            ]);
        Route::post('tourist-attractions/{tourist_attraction}/gallery-images/remove', [AdminTouristAttractionController::class, 'removeGalleryImage'])
            ->name('tourist-attractions.gallery-images.remove')
            ->middleware([
                'module:tourist_attractions',
                'permission:module.tourist_attractions.access',
                'module.permission:tourist_attractions',
            ]);
        Route::post('tourist-attractions/import-google', [AdminTouristAttractionController::class, 'importFromGoogle'])
            ->name('tourist-attractions.import-google')
            ->middleware([
                'module:tourist_attractions',
                'permission:module.tourist_attractions.access',
                'module.permission:tourist_attractions',
            ]);
        Route::resource('hotels', AdminHotelController::class)
            ->middleware([
                'module:hotels',
                'permission:module.hotels.access',
                'module.permission:hotels',
            ]);
        Route::patch('hotels/{hotel}/info', [AdminHotelController::class, 'updateInfo'])
            ->name('hotels.update-info')
            ->middleware([
                'module:hotels',
                'permission:module.hotels.access',
                'module.permission:hotels',
            ]);
        Route::patch('hotels/{hotel}/rooms', [AdminHotelController::class, 'updateRooms'])
            ->name('hotels.update-rooms')
            ->middleware([
                'module:hotels',
                'permission:module.hotels.access',
                'module.permission:hotels',
            ]);
        Route::patch('hotels/{hotel}/prices', [AdminHotelController::class, 'updatePrices'])
            ->name('hotels.update-prices')
            ->middleware([
                'module:hotels',
                'permission:module.hotels.access',
                'module.permission:hotels',
            ]);
        Route::patch('hotels/{hotel}/toggle-status', [AdminHotelController::class, 'toggleStatus'])
            ->name('hotels.toggle-status')
            ->middleware([
                'module:hotels',
                'permission:module.hotels.access',
                'module.permission:hotels',
            ]);
        Route::resource('airports', AdminAirportController::class)
            ->middleware([
                'module:airports',
                'permission:module.airports.access',
                'module.permission:airports',
            ]);
        Route::patch('airports/{airport}/toggle-status', [AdminAirportController::class, 'toggleStatus'])
            ->name('airports.toggle-status')
            ->middleware([
                'module:airports',
                'permission:module.airports.access',
                'module.permission:airports',
            ]);
        Route::resource('currencies', AdminCurrencyController::class)
            ->middleware([
                'module:currencies',
                'permission:module.currencies.access',
                'module.permission:currencies',
            ]);
        Route::post('currencies/sync-all-rates', [AdminCurrencyController::class, 'syncAllRates'])
            ->name('currencies.sync-all-rates')
            ->middleware([
                'module:currencies',
                'permission:module.currencies.access',
                'module.permission:currencies',
            ]);
        Route::post('currencies/bulk-update', [AdminCurrencyController::class, 'bulkUpdate'])
            ->name('currencies.bulk-update')
            ->middleware([
                'module:currencies',
                'permission:module.currencies.access',
                'module.permission:currencies',
            ]);
        Route::resource('destinations', AdminDestinationController::class)
            ->middleware([
                'module:destinations',
                'permission:module.destinations.access',
                'module.permission:destinations',
            ]);
        Route::patch('destinations/{destination}/toggle-status', [AdminDestinationController::class, 'toggleStatus'])
            ->name('destinations.toggle-status')
            ->middleware([
                'module:destinations',
                'permission:module.destinations.access',
                'module.permission:destinations',
            ]);
        Route::resource('transports', AdminTransportController::class)
            ->middleware([
                'module:transports',
                'permission:module.transports.access',
                'module.permission:transports',
            ]);
        Route::patch('transports/{transport}/toggle-status', [AdminTransportController::class, 'toggleStatus'])
            ->name('transports.toggle-status')
            ->middleware([
                'module:transports',
                'permission:module.transports.access',
                'module.permission:transports',
            ]);
        Route::post('transports/{transport}/gallery-images/remove', [AdminTransportController::class, 'removeGalleryImage'])
            ->name('transports.gallery-images.remove')
            ->middleware([
                'module:transports',
                'permission:module.transports.access',
                'module.permission:transports',
            ]);
    });

    // Shared module routes for vendor/activity (no URL prefix)
    Route::group([], function () {
        Route::resource('vendors', AdminVendorController::class)
            ->except(['show'])
            ->middleware([
                'module:vendor_management',
                'permission:module.vendor_management.access',
                'module.permission:vendor_management',
            ]);
        Route::patch('vendors/{vendor}/toggle-status', [AdminVendorController::class, 'toggleStatus'])
            ->name('vendors.toggle-status')
            ->middleware([
                'module:vendor_management',
                'permission:module.vendor_management.access',
                'module.permission:vendor_management',
            ]);
        Route::resource('activities', AdminActivityController::class)
            ->except(['show'])
            ->middleware([
                'module:activities',
                'permission:module.activities.access',
                'module.permission:activities',
            ]);
        Route::resource('island-transfers', AdminIslandTransferController::class)
            ->except(['show'])
            ->middleware([
                'module:island_transfers',
                'permission:module.island_transfers.access',
                'module.permission:island_transfers',
            ]);
        Route::post('island-transfers/{island_transfer}/duplicate', [AdminIslandTransferController::class, 'duplicate'])
            ->name('island-transfers.duplicate')
            ->middleware([
                'module:island_transfers',
                'permission:module.island_transfers.access',
                'module.permission:island_transfers',
            ]);
        Route::get('activities/{activity}', [AdminActivityController::class, 'show'])
            ->name('activities.show')
            ->middleware([
                'module:activities',
                'permission:module.activities.access',
                'module.permission:activities',
            ]);
        Route::get('island-transfers/{island_transfer}', [AdminIslandTransferController::class, 'show'])
            ->name('island-transfers.show')
            ->middleware([
                'module:island_transfers',
                'permission:module.island_transfers.access',
                'module.permission:island_transfers',
            ]);
        Route::patch('activities/{activity}/toggle-status', [AdminActivityController::class, 'toggleStatus'])
            ->name('activities.toggle-status')
            ->middleware([
                'module:activities',
                'permission:module.activities.access',
                'module.permission:activities',
            ]);
        Route::patch('island-transfers/{island_transfer}/toggle-status', [AdminIslandTransferController::class, 'toggleStatus'])
            ->name('island-transfers.toggle-status')
            ->middleware([
                'module:island_transfers',
                'permission:module.island_transfers.access',
                'module.permission:island_transfers',
            ]);
        Route::post('island-transfers/{island_transfer}/gallery-images/remove', [AdminIslandTransferController::class, 'removeGalleryImage'])
            ->name('island-transfers.gallery-images.remove')
            ->middleware([
                'module:island_transfers',
                'permission:module.island_transfers.access',
                'module.permission:island_transfers',
            ]);
        Route::post('activities/{activity}/gallery-images/remove', [AdminActivityController::class, 'removeGalleryImage'])
            ->name('activities.gallery-images.remove')
            ->middleware([
                'module:activities',
                'permission:module.activities.access',
                'module.permission:activities',
            ]);
        Route::resource('food-beverages', AdminFoodBeverageController::class)
            ->except(['show'])
            ->middleware([
                'module:food_beverages',
                'permission:module.food_beverages.access',
                'module.permission:food_beverages',
            ]);
        Route::patch('food-beverages/{food_beverage}/toggle-status', [AdminFoodBeverageController::class, 'toggleStatus'])
            ->name('food-beverages.toggle-status')
            ->middleware([
                'module:food_beverages',
                'permission:module.food_beverages.access',
                'module.permission:food_beverages',
            ]);
        Route::post('food-beverages/{food_beverage}/gallery-images/remove', [AdminFoodBeverageController::class, 'removeGalleryImage'])
            ->name('food-beverages.gallery-images.remove')
            ->middleware([
                'module:food_beverages',
                'permission:module.food_beverages.access',
                'module.permission:food_beverages',
            ]);

    });

    // ...existing code...

    // ----------------------------------------------------------------------------------------------------------
    // Manager & Marketing
    // ----------------------------------------------------------------------------------------------------------
    Route::group([], function () {
        Route::get('/manager-dashboard', [ManagerDashboardController::class, 'index'])
            ->name('dashboard.manager')
            ->middleware(['permission:dashboard.manager.view']);
        Route::get('/marketing-dashboard', [MarketingDashboardController::class, 'index'])
            ->name('dashboard.marketing')
            ->middleware(['permission:dashboard.marketing.view']);
    });
    // ----------------------------------------------------------------------------------------------------------
    // Finance
    // ----------------------------------------------------------------------------------------------------------
    Route::group([], function () {
        Route::get('/finance-dashboard', [FinanceDashboardController::class, 'index'])
            ->name('dashboard.finance')
            ->middleware(['permission:dashboard.finance.view']);
        Route::get('invoices', [FinanceInvoiceController::class, 'index'])
            ->name('invoices.index')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'module.permission:invoices',
            ]);
        Route::get('invoices/{invoice}', [FinanceInvoiceController::class, 'show'])
            ->name('invoices.show')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'module.permission:invoices',
            ]);
        Route::get('invoices/{invoice}/edit', [FinanceInvoiceController::class, 'edit'])
            ->name('invoices.edit')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'module.permission:invoices',
            ]);
        Route::patch('invoices/{invoice}', [FinanceInvoiceController::class, 'update'])
            ->name('invoices.update')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'module.permission:invoices',
            ]);
        Route::post('invoices/{invoice}/issue', [FinanceInvoiceController::class, 'issue'])
            ->name('invoices.issue')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'module.permission:invoices',
            ]);
        Route::post('invoices/{invoice}/void', [FinanceInvoiceController::class, 'void'])
            ->name('invoices.void')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'module.permission:invoices',
            ]);
        Route::post('invoices/{invoice}/cancel', [FinanceInvoiceController::class, 'cancel'])
            ->name('invoices.cancel')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'module.permission:invoices',
            ]);
        Route::get('payments', [FinancePaymentController::class, 'index'])
            ->name('payments.index')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'permission:payments.view',
            ]);
        Route::get('payments/create', [FinancePaymentController::class, 'create'])
            ->name('payments.create')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'permission:payments.create',
            ]);
        Route::post('payments', [FinancePaymentController::class, 'store'])
            ->name('payments.store')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'permission:payments.create',
            ]);
        Route::get('payments/{payment}', [FinancePaymentController::class, 'show'])
            ->name('payments.show')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'permission:payments.view',
            ]);
        Route::post('payments/{payment}/confirm', [FinancePaymentController::class, 'confirm'])
            ->name('payments.confirm')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'permission:payments.confirm',
            ]);
        Route::post('payments/{payment}/reject', [FinancePaymentController::class, 'reject'])
            ->name('payments.reject')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'permission:payments.reject',
            ]);
        Route::post('payments/{payment}/cancel', [FinancePaymentController::class, 'cancel'])
            ->name('payments.cancel')
            ->middleware([
                'module:invoices',
                'permission:module.invoices.access',
                'permission:payments.cancel',
            ]);
    });
    // ----------------------------------------------------------------------------------------------------------
    // Director
    // ----------------------------------------------------------------------------------------------------------
    Route::group([], function () {
        Route::get('/director-dashboard', [DirectorDashboardController::class, 'index'])
            ->name('dashboard.director')
            ->middleware(['permission:dashboard.director.view']);
    });
    // ----------------------------------------------------------------------------------------------------------
    // Reservation
    // ----------------------------------------------------------------------------------------------------------
    Route::group([], function () {
        Route::get('/reservation-dashboard', [ReservationDashboardController::class, 'index'])
            ->name('dashboard.reservation')
            ->middleware(['permission:dashboard.reservation.view']);
        Route::post('quotations/{quotation}/generate-booking', [\App\Http\Controllers\BookingController::class, 'generateFromQuotation'])
            ->name('bookings.generate-from-quotation')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'module.permission:bookings',
            ]);
        Route::resource('bookings', \App\Http\Controllers\BookingController::class)
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'module.permission:bookings',
            ]);
        Route::get('bookings/{booking}/adjustments', [BookingAdjustmentController::class, 'index'])
            ->name('bookings.adjustments.index')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.view',
                'module.permission:bookings',
            ]);
        Route::get('bookings/{booking}/adjustments/create', [BookingAdjustmentController::class, 'create'])
            ->name('bookings.adjustments.create')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.create',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/adjustments', [BookingAdjustmentController::class, 'store'])
            ->name('bookings.adjustments.store')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.create',
                'module.permission:bookings',
            ]);
        Route::get('booking-adjustments/{adjustment}', [BookingAdjustmentController::class, 'show'])
            ->name('booking-adjustments.show')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.view',
                'module.permission:bookings',
            ]);
        Route::get('booking-adjustments/{adjustment}/edit', [BookingAdjustmentController::class, 'edit'])
            ->name('booking-adjustments.edit')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.update',
                'module.permission:bookings',
            ]);
        Route::patch('booking-adjustments/{adjustment}', [BookingAdjustmentController::class, 'update'])
            ->name('booking-adjustments.update')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.update',
                'module.permission:bookings',
            ]);
        Route::post('booking-adjustments/{adjustment}/submit', [BookingAdjustmentController::class, 'submit'])
            ->name('booking-adjustments.submit')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.submit',
                'module.permission:bookings',
            ]);
        Route::post('booking-adjustments/{adjustment}/approve', [BookingAdjustmentController::class, 'approve'])
            ->name('booking-adjustments.approve')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.approve',
                'module.permission:bookings',
            ]);
        Route::post('booking-adjustments/{adjustment}/reject', [BookingAdjustmentController::class, 'reject'])
            ->name('booking-adjustments.reject')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.reject',
                'module.permission:bookings',
            ]);
        Route::post('booking-adjustments/{adjustment}/apply', [BookingAdjustmentController::class, 'apply'])
            ->name('booking-adjustments.apply')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.apply',
                'module.permission:bookings',
            ]);
        Route::post('booking-adjustments/{adjustment}/cancel', [BookingAdjustmentController::class, 'cancel'])
            ->name('booking-adjustments.cancel')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_adjustments.cancel',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/services/{quotationItem}/book', [\App\Http\Controllers\BookingController::class, 'bookServiceItem'])
            ->name('bookings.services.book')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/service-groups/{quotationItem}/book', [\\App\\Http\\Controllers\\BookingController::class, 'bookServiceGroup'])
            ->name('bookings.services.book-group')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::patch('bookings/{booking}/services/{quotationItem}/book', [\App\Http\Controllers\BookingController::class, 'updateServiceItem'])
            ->name('bookings.services.update')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::patch('bookings/{booking}/services/{quotationItem}/cancel', [\App\Http\Controllers\BookingController::class, 'cancelServiceItem'])
            ->name('bookings.services.cancel')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/cancel', [\App\Http\Controllers\BookingController::class, 'cancel'])
            ->name('bookings.cancel')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::get('bookings/{booking}/settlement', [BookingSettlementController::class, 'show'])
            ->name('bookings.settlement.show')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_settlements.view',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/settlement/review', [BookingSettlementController::class, 'review'])
            ->name('bookings.settlement.review')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_settlements.review',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/settlement/mark-settled', [BookingSettlementController::class, 'markSettled'])
            ->name('bookings.settlement.mark-settled')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_settlements.mark_settled',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/settlement/close', [BookingSettlementController::class, 'close'])
            ->name('bookings.settlement.close')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:booking_settlements.close_booking',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/operation/ready', [\App\Http\Controllers\BookingController::class, 'markReadyToOperate'])
            ->name('bookings.operation.ready')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.prepare',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/operation/start', [\App\Http\Controllers\BookingController::class, 'startOperation'])
            ->name('bookings.operation.start')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.start',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/operation/complete', [\App\Http\Controllers\BookingController::class, 'completeService'])
            ->name('bookings.operation.complete')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.complete',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/operation/issue', [\App\Http\Controllers\BookingController::class, 'reportOperationIssue'])
            ->name('bookings.operation.issue')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.issue',
                'module.permission:bookings',
            ]);
        Route::get('bookings/{booking}/spk', [\App\Http\Controllers\BookingController::class, 'showSpk'])
            ->name('bookings.spk')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.spk.view',
                'module.permission:bookings',
            ]);
        Route::get('bookings/{booking}/spk/print', [\App\Http\Controllers\BookingController::class, 'showSpk'])
            ->name('bookings.spk.print')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.spk.print',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/items/{bookingItem}/vendor-confirm', [\App\Http\Controllers\BookingController::class, 'confirmItemVendor'])
            ->name('bookings.items.vendor-confirm')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.vendor_confirm',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/items/{bookingItem}/vendor-not-available', [\App\Http\Controllers\BookingController::class, 'markItemVendorNotAvailable'])
            ->name('bookings.items.vendor-not-available')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.vendor_confirm',
                'module.permission:bookings',
            ]);
        Route::patch('bookings/{booking}/items/{bookingItem}/dispatch', [\App\Http\Controllers\BookingController::class, 'updateItemDispatch'])
            ->name('bookings.items.dispatch.update')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.dispatch',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/items/{bookingItem}/dispatch/ready', [\App\Http\Controllers\BookingController::class, 'markItemDispatchReady'])
            ->name('bookings.items.dispatch.ready')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.dispatch',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/items/{bookingItem}/dispatch/complete', [\App\Http\Controllers\BookingController::class, 'markItemDispatchCompleted'])
            ->name('bookings.items.dispatch.complete')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.dispatch',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/items/{bookingItem}/issues', [\App\Http\Controllers\BookingItemIssueController::class, 'store'])
            ->name('bookings.items.issues.store')
            ->middleware(['module:bookings', 'permission:module.bookings.access', 'permission:bookings.operation.dispatch', 'module.permission:bookings']);
        Route::patch('bookings/{booking}/issues/{issue}', [\App\Http\Controllers\BookingItemIssueController::class, 'update'])
            ->name('bookings.issues.update')
            ->middleware(['module:bookings', 'permission:module.bookings.access', 'permission:bookings.operation.dispatch', 'module.permission:bookings']);
        Route::post('bookings/{booking}/items/{bookingItem}/dispatch/issue', [\App\Http\Controllers\BookingController::class, 'reportItemDispatchIssue'])
            ->name('bookings.items.dispatch.issue')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:bookings.operation.dispatch',
                'module.permission:bookings',
            ]);
        Route::get('bookings/{booking}/reconciliation', [BookingReconciliationController::class, 'show'])
            ->name('bookings.reconciliation.show')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'module.permission:bookings',
            ]);
        Route::patch('bookings/{booking}/reconciliation/items/{bookingItem}', [BookingReconciliationController::class, 'updateItem'])
            ->name('bookings.reconciliation.items.update')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/reconciliation/finalize', [BookingReconciliationController::class, 'finalize'])
            ->name('bookings.reconciliation.finalize')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/invoices/proforma', [\App\Http\Controllers\BookingController::class, 'generateProformaInvoice'])
            ->name('bookings.invoices.proforma')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::post('bookings/{booking}/invoices/final', [\App\Http\Controllers\BookingController::class, 'generateFinalInvoice'])
            ->name('bookings.invoices.final')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::get('booking-items/{bookingItem}/voucher', [\App\Http\Controllers\BookingItemVoucherController::class, 'edit'])
            ->name('booking-items.voucher.edit')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'module.permission:bookings',
            ]);
        Route::post('booking-items/{bookingItem}/voucher/generate', [\App\Http\Controllers\BookingItemVoucherController::class, 'generate'])
            ->name('booking-items.voucher.generate')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::post('booking-items/{bookingItem}/voucher/reissue', [\App\Http\Controllers\BookingItemVoucherController::class, 'reissue'])
            ->name('booking-items.voucher.reissue')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::match(['post', 'put', 'patch'], 'booking-items/{bookingItem}/voucher', [\App\Http\Controllers\BookingItemVoucherController::class, 'upsert'])
            ->name('booking-items.voucher.upsert')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'permission:module.bookings.update',
                'module.permission:bookings',
            ]);
        Route::get('booking-items/{bookingItem}/voucher/pdf', [\App\Http\Controllers\BookingItemVoucherController::class, 'pdf'])
            ->name('booking-items.voucher.pdf')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'module.permission:bookings',
            ]);
        Route::get('bookings/export/csv', [\App\Http\Controllers\BookingController::class, 'exportCsv'])
            ->name('bookings.export')
            ->middleware([
                'module:bookings',
                'permission:module.bookings.access',
                'module.permission:bookings',
            ]);
    });

    // ----------------------------------------------------------------------------------------------------------
    // Editor
    // ----------------------------------------------------------------------------------------------------------
    Route::group([], function () {
        Route::get('/editor-dashboard', [EditorDashboardController::class, 'index'])
            ->name('dashboard.editor')
            ->middleware(['permission:dashboard.editor.view']);
    });
});

require __DIR__.'/auth.php';

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\FoodBeverage;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Models\Inquiry;
use App\Models\IslandTransfer;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\ServiceCancellationPolicy;
use App\Models\TransportUnit;
use App\Models\User;
use App\Services\BookingAdjustmentService;
use App\Services\BookingLifecycleService;
use App\Services\BookingSnapshotService;
use App\Services\BookingVoucherService;
use App\Services\CancellationPolicyService;
use App\Services\InvoiceService;
use App\Services\Quotation\QuotationWorkflowService;
use App\Support\CompanySettingsCache;
use App\Support\Concerns\ResolvesInquiryHandler;
use App\Support\BookingServiceDateResolver;
use App\Support\Workflow\BookingWorkflow;
use App\Support\Workflow\QuotationStatusNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    use ResolvesInquiryHandler;

    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly BookingVoucherService $voucherService,
        private readonly BookingAdjustmentService $bookingAdjustmentService,
        private readonly BookingSnapshotService $bookingSnapshotService,
        private readonly CancellationPolicyService $cancellationPolicyService,
        private readonly QuotationWorkflowService $quotationWorkflowService,
        private readonly BookingLifecycleService $bookingLifecycleService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $query = Booking::query()
            ->withCount([
                'items',
                'items as items_with_voucher_count' => fn ($itemQuery) => $itemQuery->whereHas('voucher'),
            ])
            ->with([
                'quotation' => function ($quotationQuery) {
                    $quotationQuery
                        ->withCount('items')
                        ->with('inquiry.customer', 'inquiry.handledBy:id,name');
                },
            ]);

        $this->applyBookingIndexFilters($query);

        // Status counts are calculated from the full filtered result set, not the current page.
        $tabCountQuery = Booking::query();
        $this->applyBookingIndexFilters($tabCountQuery, false, false);
        $bookingStatusCounts = $tabCountQuery
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();

        $bookingStageGroups = BookingWorkflow::stageGroups();
        $bookingStageLabels = BookingWorkflow::stageLabels();
        $bookingTabs = [[
            'key' => 'all',
            'label' => ui_phrase('All'),
            'url' => route('bookings.index', request()->except(['status', 'stage', 'page'])),
            'count' => array_sum($bookingStatusCounts),
        ]];
        foreach ($bookingStageGroups as $stage => $statuses) {
            $bookingTabs[] = [
                'key' => $stage,
                'label' => ui_phrase($bookingStageLabels[$stage] ?? 'All'),
                'url' => route('bookings.index', array_merge(request()->except(['status', 'stage', 'page']), ['stage' => $stage])),
                'count' => array_sum(array_map(fn ($status) => (int) ($bookingStatusCounts[$status] ?? 0), $statuses)),
            ];
        }
        $activeBookingStage = (string) request('stage', 'all');

        $perPage = (int) request('per_page', 10);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 10;

        $bookings = $query->latest()->paginate($perPage)->withQueryString();
        $bookingMetrics = $this->buildBookingIndexMetrics($bookingStatusCounts);
        $bookingRows = $this->buildBookingIndexRows($bookings);
        $quotations = Quotation::query()
            ->with('inquiry.customer', 'inquiry.handledBy:id,name')
            ->whereHas('booking')
            ->orderBy('created_at', 'desc')
            ->get();
        $quotationSuggestions = $this->buildBookingQuotationSuggestions($quotations);
        $perPageOptions = [10, 25, 50, 100];

        return view('modules.bookings.index', compact(
            'bookings',
            'bookingMetrics',
            'bookingRows',
            'quotationSuggestions',
            'perPageOptions',
            'bookingTabs',
            'activeBookingStage'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $preferredQuotationId = (int) request('quotation_id', 0);
        $quotations = $this->eligibleQuotationQuery()
            ->get();

        if ($preferredQuotationId > 0 && ! $quotations->contains(fn ($quotation) => (int) $quotation->id === $preferredQuotationId)) {
            return redirect()
                ->route('bookings.index')
                ->with('error', ui_phrase('Selected quotation is not eligible for booking.'));
        }

        $this->loadQuotationServiceableRelations($quotations);

        return view('modules.bookings.create', compact('quotations', 'preferredQuotationId'));
    }

    /**
     * Generate a booking directly from an approved quotation.
     */
    public function generateFromQuotation(Quotation $quotation)
    {
        $booking = $this->createBookingFromQuotation([
            'quotation_id' => (int) $quotation->id,
        ]);

        return redirect()
            ->route('bookings.edit', $booking)
            ->with(
                $booking->wasRecentlyCreated ? 'success' : 'info',
                ui_phrase($booking->wasRecentlyCreated ? 'Booking generated successfully.' : 'This quotation already has a booking.')
            );
    }

    /**
     * Store a booking submitted through the legacy booking form.
     */
    public function store(StoreBookingRequest $request)
    {
        $booking = $this->createBookingFromQuotation($request->validated());

        return redirect()
            ->route('bookings.edit', $booking)
            ->with(
                $booking->wasRecentlyCreated ? 'success' : 'info',
                ui_phrase($booking->wasRecentlyCreated ? 'Booking created successfully.' : 'This quotation already has a booking.')
            );
    }

    /**
     * Create a booking using the approved quotation as the authoritative source.
     *
     * The quotation row lock serializes all booking entry points, including
     * simultaneous requests from the direct-generation and legacy form routes.
     */
    private function createBookingFromQuotation(array $validated): Booking
    {
        return DB::transaction(function () use ($validated): Booking {
            $quotationId = (int) ($validated['quotation_id'] ?? 0);
            $quotation = Quotation::query()
                ->with(['items.serviceable'])
                ->whereKey($quotationId)
                ->lockForUpdate()
                ->firstOrFail();

            $existingBooking = $quotation->booking()->first();
            if ($existingBooking) {
                return $existingBooking;
            }

            $this->assertBookingEligibility($quotation);
            $this->assertNoActiveBookingInRevisionChain($quotation);

            unset($validated['items']);
            $validated['quotation_id'] = (int) $quotation->id;
            $validated['travel_date'] = $validated['travel_date']
                ?? optional($quotation->service_date)->format('Y-m-d');

            if (! $validated['travel_date']) {
                throw ValidationException::withMessages([
                    'quotation_id' => ui_phrase('Quotation service date is required to generate a booking.'),
                ]);
            }

            $validated['pax_adult'] = (int) ($validated['pax_adult'] ?? $quotation->pax_adult ?? 0);
            $validated['pax_child'] = (int) ($validated['pax_child'] ?? $quotation->pax_child ?? 0);
            if (($validated['pax_adult'] + $validated['pax_child']) <= 0) {
                throw ValidationException::withMessages([
                    'quotation_id' => ui_phrase('Pax adult and child cannot both be zero.'),
                ]);
            }

            $this->applyBookingSnapshotPayload($validated);
            $validated['status'] = $this->resolveAutoStatus((string) $validated['travel_date']);
            $validated['booking_number'] = $this->generateBookingNumber();

            $booking = Booking::query()->create($validated);
            $this->syncBookingItemsFromQuotation($booking, $quotation);

            $actorId = (int) (auth()->id() ?? 0) ?: null;
            $this->quotationWorkflowService->transition(
                $quotation->fresh(),
                Quotation::STATUS_CONVERTED_TO_BOOKING,
                $actorId,
                'booking_created',
                ['booking_id' => (int) $booking->id]
            );
            $this->syncLifecycleAfterBooking($quotation->fresh());

            $this->invoiceService->generateForBooking($booking);

            return $booking;
        });
    }

    private function syncLifecycleAfterBooking(Quotation $quotation): void
    {
        $inquiryId = (int) ($quotation->inquiry_id ?? 0);
        if ($inquiryId > 0) {
            Inquiry::query()
                ->whereKey($inquiryId)
                ->update(['status' => Inquiry::FINAL_STATUS]);
        }

        $quotation->loadMissing('itinerary');
        $quotation->itinerary?->syncLifecycleStatus();
    }

    /**
     * Display the specified resource.
     */
    public function show(Booking $booking)
    {
        $booking->load([
            'quotation.inquiry.customer',
            'quotation.inquiry.creator',
            'quotation.itinerary.destination',
            'quotation.items',
            'items.serviceable',
            'items.voucher',
            'items.latestBookingLog.creator',
            'items.vendorConfirmer',
            'items.issues',
            'invoices.payments',
            'adjustments.generatedInvoice',
            'settlement.reviewer',
            'settlement.finalizer',
            'activities' => fn ($query) => $query->latest('id')->limit(30),
            'activities.user',
        ]);
        $booking->quotation?->items?->loadMorph('serviceable', [
            Activity::class => ['vendor'],
            FoodBeverage::class => ['vendor'],
            IslandTransfer::class => ['vendor'],
            TransportUnit::class => ['vendor'],
            HotelRoom::class => ['hotel'],
        ]);
        $sourceUpdatedMap = [];
        $voucherService = app(\App\Services\BookingVoucherService::class);
        foreach ($booking->items as $item) {
            $sourceUpdatedMap[$item->id] = $voucherService->isSourceUpdated($item);
        }

        $company = CompanySettingsCache::get();
        $companyName = trim((string) ($company?->company_name ?: 'BALI KAMI TOURS'));
        $companyAddress = collect([
            $company?->address ?? null,
            $company?->city ?? null,
            $company?->province ?? null,
        ])->filter(fn ($value) => trim((string) $value) !== '')->implode(', ');
        $companyEmail = trim((string) ($company?->contact_email ?? ''));

        $lifecycle = $this->bookingLifecycleService->snapshot($booking);

        return view('modules.bookings.show', compact(
            'booking',
            'sourceUpdatedMap',
            'companyName',
            'companyAddress',
            'companyEmail',
            'lifecycle'
        ));
    }

    public function showSpk(Booking $booking)
    {
        $user = request()->user();
        if (! $user?->can('bookings.operation.spk.view') && ! $user?->can('bookings.operation.spk.print')) {
            abort(403);
        }

        $booking->load([
            'quotation.inquiry.customer',
            'items.serviceable',
            'items.latestBookingLog',
        ]);
        $booking->logActivity('operation.spk_viewed', $booking, [
            'booking_id' => $booking->id,
        ]);

        return view('modules.bookings.spk', compact('booking'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Booking $booking)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }
        if ($booking->isFinal()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking is final and cannot be edited.'));
        }
        $quotations = $this->eligibleQuotationQuery($booking->id)
            ->get();
        $this->loadQuotationServiceableRelations($quotations);
        $booking->load([
            'quotation.inquiry.customer',
            'quotation.items.serviceable',
            'items.serviceable',
            'items.voucher',
            'items.latestBookingLog.creator',
            'items.vendorConfirmer',
            'items.issues.assignee',
            'items.issues.reporter',
            'items.issues.reviewer',
            'items.issues.resolver',
            'items.issues.closer',
            'invoices.payments',
            'adjustments.generatedInvoice',
            'settlement.reviewer',
            'settlement.finalizer',
        ]);
        $booking->quotation?->items?->loadMorph('serviceable', [
            Activity::class => ['vendor'],
            FoodBeverage::class => ['vendor'],
            IslandTransfer::class => ['vendor'],
            TransportUnit::class => ['vendor'],
            HotelRoom::class => ['hotel'],
        ]);

        $sourceUpdatedMap = [];
        foreach ($booking->items as $item) {
            $sourceUpdatedMap[$item->id] = $this->voucherService->isSourceUpdated($item);
        }
        $fallbackPolicyRulesMap = $this->buildFallbackPolicyRulesMap($booking);
        $issueAssignees = User::query()->orderBy('name')->get(['id', 'name']);

        $hasOperationalLock = $booking->items->contains(function ($item) {
            return $item->voucher !== null || $item->latestBookingLog !== null;
        });

        $company = CompanySettingsCache::get();
        $companyName = trim((string) ($company?->company_name ?: 'BALI KAMI TOURS'));
        $companyAddress = collect([
            $company?->address ?? null,
            $company?->city ?? null,
            $company?->province ?? null,
        ])->filter(fn ($value) => trim((string) $value) !== '')->implode(', ');
        $companyEmail = trim((string) ($company?->contact_email ?? ''));

        return view('modules.bookings.edit', compact(
            'booking',
            'quotations',
            'hasOperationalLock',
            'sourceUpdatedMap',
            'fallbackPolicyRulesMap',
            'companyName',
            'companyAddress',
            'companyEmail',
            'issueAssignees'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBookingRequest $request, Booking $booking)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }
        if ($booking->isFinal()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking is final and cannot be edited.'));
        }
        $validated = $request->validated();
        $items = $validated['items'] ?? [];
        unset($validated['items']);
        $booking->load(['items.voucher', 'items.latestBookingLog']);
        $hasOperationalLock = $booking->items->contains(function ($item) {
            return $item->voucher !== null || $item->latestBookingLog !== null;
        });

        if ($hasOperationalLock && isset($validated['quotation_id']) && (int) $validated['quotation_id'] !== (int) $booking->quotation_id) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Quotation cannot be changed because booking service and voucher history already exists.'));
        }

        if ($hasOperationalLock) {
            $validated['quotation_id'] = $booking->quotation_id;
        }
        $this->applyBookingSnapshotPayload($validated);
        $validated['status'] = $this->resolveAutoStatus((string) ($validated['travel_date'] ?? ''), (string) $booking->status);
        DB::transaction(function () use ($booking, $validated, $hasOperationalLock, $items): void {
            $booking->update($validated);
            if (! $hasOperationalLock) {
                $this->syncBookingItems($booking, $items);
            }
            $this->invoiceService->generateForBooking($booking);
        });

        return redirect()
            ->route('bookings.index')
            ->with('success', ui_phrase('Booking updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Booking $booking)
    {
        if (! $this->canManageBooking($booking, 'delete')) {
            return $this->denyBookingMutation($booking);
        }
        if ($booking->isFinal()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking is final and cannot be deleted.'));
        }
        $booking->delete();

        return redirect()
            ->route('bookings.index')
            ->with('success', ui_phrase('Booking deleted successfully.'));
    }

    public function cancel(Booking $booking)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }
        if ($booking->isFinal()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking is final and cannot be cancelled.'));
        }

        $invoiceStatus = (string) ($booking->invoice?->status ?? '');
        if (in_array($invoiceStatus, ['partially_paid', 'paid', 'overpaid'], true)) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking cannot be cancelled because invoice already has payment records.'));
        }

        if ($booking->isCancelled()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('success', ui_phrase('Booking is already cancelled.'));
        }

        DB::transaction(function () use ($booking): void {
            $booking->update(['status' => BookingWorkflow::STATUS_CANCELLED]);

            $items = $booking->items()->with('voucher')->lockForUpdate()->get();
            foreach ($items as $item) {
                if ($item->status !== BookingItem::STATUS_USED && $item->status !== BookingItem::STATUS_NOT_USED) {
                    $item->update([
                        'status' => BookingItem::STATUS_CANCELLED,
                        'vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_CANCELLED,
                        'cancelled_at' => $item->cancelled_at ?? now(),
                    ]);
                }

                if ($item->status === BookingItem::STATUS_CANCELLED && $item->vendor_confirmation_status !== BookingItem::VENDOR_CONFIRMATION_CANCELLED) {
                    $item->update(['vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_CANCELLED]);
                }

                if ($item->voucher && $item->voucher->status !== \App\Models\BookingItemVoucher::STATUS_USED) {
                    $item->voucher->update([
                        'status' => \App\Models\BookingItemVoucher::STATUS_CANCELLED,
                        'updated_by' => auth()->id(),
                    ]);
                }
            }

            $booking->logActivity('booking.cancelled', $booking, [
                'reason' => 'Booking cancelled by user.',
                'cancelled_item_count' => $items->count(),
            ]);
        });

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', ui_phrase('Booking cancelled successfully.'));
    }

    public function generateProformaInvoice(Request $request, Booking $booking)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }

        try {
            $invoice = $this->invoiceService->generateProformaForBooking($booking);
            if (! $invoice) {
                return redirect()
                    ->route('bookings.show', $booking)
                    ->with('error', ui_phrase('Proforma invoice cannot be generated yet. Ensure voucher for booking items is available.'));
            }
        } catch (RuntimeException $e) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase($e->getMessage()));
        }

        $booking->logActivity('invoice.proforma_generated', $booking, [
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
        ]);
        $this->bookingLifecycleService->advanceIfReady($booking, 'proforma_generated');

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', ui_phrase('Proforma invoice generated successfully.'));
    }

    public function generateFinalInvoice(Request $request, Booking $booking)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }

        try {
            $invoice = $this->invoiceService->generateFinalForBooking($booking);
            if (! $invoice) {
                return redirect()
                    ->route('bookings.show', $booking)
                    ->with('error', ui_phrase('Final invoice could not be generated.'));
            }
        } catch (RuntimeException $e) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase($e->getMessage()));
        }

        $booking->logActivity('invoice.final_generated', $booking, [
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
        ]);
        $this->bookingLifecycleService->advanceIfReady($booking, 'final_invoice_generated');

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', ui_phrase('Final invoice generated successfully.'));
    }

    public function markReadyToOperate(Request $request, Booking $booking)
    {
        if (! $request->user()?->can('bookings.operation.prepare')) {
            abort(403);
        }
        if ($booking->isFinal() || $booking->isCancelled()) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking is final and cannot be edited.'));
        }

        $currentStatus = (string) ($booking->status ?? '');
        $normalizedStatus = BookingWorkflow::normalizeStatus($currentStatus);
        if ($currentStatus === BookingWorkflow::STATUS_READY_TO_OPERATE) {
            return redirect()->route('bookings.show', $booking)
                ->with('success', ui_phrase('Booking is already ready to operate.'));
        }
        if (! in_array($normalizedStatus, [BookingWorkflow::STATUS_CREATED, BookingWorkflow::STATUS_READY_TO_OPERATE], true)) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking status is not eligible to be marked as ready to operate.'));
        }
        if (! $this->bookingLifecycleService->isPaymentSatisfied($booking)) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking cannot be marked ready to operate because payment requirement is not satisfied.'));
        }

        $booking->update(['status' => BookingWorkflow::STATUS_READY_TO_OPERATE]);
        $booking->logActivity('operation.ready_to_operate', $booking, [
            'from_status' => $currentStatus,
            'to_status' => BookingWorkflow::STATUS_READY_TO_OPERATE,
        ]);

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase('Booking marked as ready to operate.'));
    }

    public function startOperation(Request $request, Booking $booking)
    {
        if (! $request->user()?->can('bookings.operation.start')) {
            abort(403);
        }
        if ((string) ($booking->status ?? '') !== BookingWorkflow::STATUS_READY_TO_OPERATE) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('Only ready to operate booking can start operation.'));
        }

        $fromStatus = (string) ($booking->status ?? '');
        $booking->update(['status' => BookingWorkflow::STATUS_IN_OPERATION]);
        $booking->logActivity('operation.started', $booking, [
            'from_status' => $fromStatus,
            'to_status' => BookingWorkflow::STATUS_IN_OPERATION,
        ]);

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase('Booking operation has started.'));
    }

    public function completeService(Request $request, Booking $booking)
    {
        if (! $request->user()?->can('bookings.operation.complete')) {
            abort(403);
        }
        if ((string) ($booking->status ?? '') !== BookingWorkflow::STATUS_IN_OPERATION) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('Only in operation booking can be marked as service completed.'));
        }

        $fromStatus = (string) ($booking->status ?? '');
        $booking->update(['status' => BookingWorkflow::STATUS_SERVICE_COMPLETED]);
        $booking->logActivity('operation.service_completed', $booking, [
            'from_status' => $fromStatus,
            'to_status' => BookingWorkflow::STATUS_SERVICE_COMPLETED,
        ]);
        $advancedTo = $this->bookingLifecycleService->advanceIfReady($booking, 'service_completed');

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase($advancedTo === BookingWorkflow::STATUS_RECONCILIATION
                ? 'Booking service marked as completed and moved to reconciliation.'
                : 'Booking service marked as completed.'));
    }

    public function reportOperationIssue(Request $request, Booking $booking)
    {
        if (! $request->user()?->can('bookings.operation.issue')) {
            abort(403);
        }

        $validated = $request->validate([
            'issue_note' => ['required', 'string', 'max:5000'],
            'booking_item_id' => ['nullable', 'integer'],
        ]);

        $bookingItemId = (int) ($validated['booking_item_id'] ?? 0);
        if ($bookingItemId > 0 && ! $booking->items()->whereKey($bookingItemId)->exists()) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('Selected booking item is not part of this booking.'));
        }

        $booking->logActivity('operation.issue_reported', $booking, [
            'issue_note' => trim((string) $validated['issue_note']),
            'booking_item_id' => $bookingItemId > 0 ? $bookingItemId : null,
        ]);

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase('Operation issue has been reported.'));
    }

    public function confirmItemVendor(Request $request, Booking $booking, BookingItem $bookingItem)
    {
        if (! $request->user()?->can('bookings.operation.vendor_confirm')) {
            abort(403);
        }
        if ((int) $bookingItem->booking_id !== (int) $booking->id) {
            abort(404);
        }
        if ($booking->isFinal() || (string) $booking->status === 'cancelled' || $bookingItem->isCancelled()) {
            return redirect()->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Vendor confirmation is not allowed for a cancelled service or closed booking.'));
        }

        $bookingItem->loadMissing('quotationItem');
        $isHotelService = $bookingItem->quotationItem && $bookingItem->quotationItem->isHotelService();

        $validated = $request->validate([
            'hotel_confirmation_number' => $isHotelService ? ['required', 'string', 'max:255'] : ['nullable', 'string', 'max:255'],
        ]);

        $updateData = [
            'vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_CONFIRMED,
            'vendor_confirmed_at' => now(),
            'vendor_confirmed_by' => auth()->id(),
            'vendor_unavailable_reason' => null,
        ];

        if ($isHotelService) {
            $updateData['hotel_confirmation_number'] = trim((string) ($validated['hotel_confirmation_number'] ?? ''));
        }

        $bookingItem->update($updateData);
        $booking->logActivity('operation.item_vendor_confirmed', $booking, [
            'booking_item_id' => $bookingItem->id,
            'description' => $bookingItem->description,
        ]);

        try {
            $this->syncBookingItemVoucherAndProforma($bookingItem->fresh(), 'vendor_confirmation');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('bookings.edit', $booking)
                ->with('warning', ui_phrase('Vendor confirmation was saved. Voucher or proforma invoice will need to be retried.'));
        }

        $message = $bookingItem->fresh()->status === BookingItem::STATUS_BOOKED
            ? 'Vendor confirmation has been recorded and voucher eligibility has been checked.'
            : 'Vendor confirmation has been recorded. Voucher will be generated after this service is booked.';

        return redirect()->route('bookings.edit', $booking)
            ->with('success', ui_phrase($message));
    }

    public function markItemVendorNotAvailable(Request $request, Booking $booking, BookingItem $bookingItem)
    {
        if (! $request->user()?->can('bookings.operation.vendor_confirm')) {
            abort(403);
        }
        if ((int) $bookingItem->booking_id !== (int) $booking->id) {
            abort(404);
        }
        if ($booking->isFinal() || (string) $booking->status === 'cancelled' || $bookingItem->isCancelled()) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('Vendor status cannot be changed for a cancelled service or closed booking.'));
        }

        $validated = $request->validate([
            'vendor_unavailable_reason' => ['required', 'string', 'max:2000'],
        ]);

        $reason = trim((string) ($validated['vendor_unavailable_reason'] ?? ''));
        $bookingItem->update([
            'vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_NOT_AVAILABLE,
            'vendor_unavailable_reason' => $reason,
            'vendor_confirmed_at' => null,
            'vendor_confirmed_by' => null,
        ]);
        $booking->logActivity('operation.item_vendor_not_available', $booking, [
            'booking_item_id' => $bookingItem->id,
            'description' => $bookingItem->description,
            'reason' => $reason,
        ]);

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase('Vendor marked as not available for this item.'));
    }

    public function updateItemDispatch(Request $request, Booking $booking, BookingItem $bookingItem)
    {
        if (! $request->user()?->can('bookings.operation.dispatch')) {
            abort(403);
        }
        if ((int) $bookingItem->booking_id !== (int) $booking->id) {
            abort(404);
        }

        $validated = $request->validate([
            'operation_notes' => ['nullable', 'string', 'max:5000'],
            'assigned_driver_name' => ['nullable', 'string', 'max:255'],
            'assigned_driver_phone' => ['nullable', 'string', 'max:255'],
            'assigned_guide_name' => ['nullable', 'string', 'max:255'],
            'assigned_guide_phone' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $request->user()?->can('bookings.operation.assign_driver')) {
            unset($validated['assigned_driver_name'], $validated['assigned_driver_phone']);
        }
        if (! $request->user()?->can('bookings.operation.assign_guide')) {
            unset($validated['assigned_guide_name'], $validated['assigned_guide_phone']);
        }

        $before = [
            'assigned_driver_name' => (string) ($bookingItem->assigned_driver_name ?? ''),
            'assigned_driver_phone' => (string) ($bookingItem->assigned_driver_phone ?? ''),
            'assigned_guide_name' => (string) ($bookingItem->assigned_guide_name ?? ''),
            'assigned_guide_phone' => (string) ($bookingItem->assigned_guide_phone ?? ''),
            'operation_notes' => (string) ($bookingItem->operation_notes ?? ''),
        ];
        $bookingItem->update($validated);
        $booking->logActivity('operation.item_dispatch_updated', $booking, [
            'booking_item_id' => $bookingItem->id,
            'changes' => $validated,
        ]);
        if (
            (($validated['assigned_driver_name'] ?? '') !== '' || ($validated['assigned_driver_phone'] ?? '') !== '')
            && (
                ($before['assigned_driver_name'] ?? '') !== (string) ($bookingItem->assigned_driver_name ?? '')
                || ($before['assigned_driver_phone'] ?? '') !== (string) ($bookingItem->assigned_driver_phone ?? '')
            )
        ) {
            $booking->logActivity('operation.item_driver_assigned', $booking, [
                'booking_item_id' => $bookingItem->id,
                'driver_name' => $bookingItem->assigned_driver_name,
                'driver_phone' => $bookingItem->assigned_driver_phone,
            ]);
        }
        if (
            (($validated['assigned_guide_name'] ?? '') !== '' || ($validated['assigned_guide_phone'] ?? '') !== '')
            && (
                ($before['assigned_guide_name'] ?? '') !== (string) ($bookingItem->assigned_guide_name ?? '')
                || ($before['assigned_guide_phone'] ?? '') !== (string) ($bookingItem->assigned_guide_phone ?? '')
            )
        ) {
            $booking->logActivity('operation.item_guide_assigned', $booking, [
                'booking_item_id' => $bookingItem->id,
                'guide_name' => $bookingItem->assigned_guide_name,
                'guide_phone' => $bookingItem->assigned_guide_phone,
            ]);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase('Dispatch information has been updated.'));
    }

    public function markItemDispatchReady(Request $request, Booking $booking, BookingItem $bookingItem)
    {
        if (! $request->user()?->can('bookings.operation.dispatch')) {
            abort(403);
        }
        if ((int) $bookingItem->booking_id !== (int) $booking->id) {
            abort(404);
        }

        $bookingItem->update([
            'dispatch_status' => BookingItem::DISPATCH_READY,
        ]);
        $booking->logActivity('operation.item_ready', $booking, [
            'booking_item_id' => $bookingItem->id,
        ]);

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase('Booking item marked as ready.'));
    }

    public function markItemDispatchCompleted(Request $request, Booking $booking, BookingItem $bookingItem)
    {
        if (! $request->user()?->can('bookings.operation.dispatch')) {
            abort(403);
        }
        if ((int) $bookingItem->booking_id !== (int) $booking->id) {
            abort(404);
        }

        $bookingItem->update([
            'dispatch_status' => BookingItem::DISPATCH_COMPLETED,
        ]);
        $booking->logActivity('operation.item_completed', $booking, [
            'booking_item_id' => $bookingItem->id,
        ]);

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase('Booking item marked as completed.'));
    }

    public function reportItemDispatchIssue(Request $request, Booking $booking, BookingItem $bookingItem)
    {
        if (! $request->user()?->can('bookings.operation.dispatch')) {
            abort(403);
        }
        if ((int) $bookingItem->booking_id !== (int) $booking->id) {
            abort(404);
        }

        $validated = $request->validate([
            'issue_note' => ['required', 'string', 'max:5000'],
        ]);

        $bookingItem->update([
            'dispatch_status' => BookingItem::DISPATCH_ISSUE,
            'issue_note' => trim((string) $validated['issue_note']),
        ]);
        $booking->logActivity('operation.item_issue_reported', $booking, [
            'booking_item_id' => $bookingItem->id,
            'issue_note' => $bookingItem->issue_note,
        ]);

        return redirect()->route('bookings.show', $booking)
            ->with('success', ui_phrase('Booking item issue has been reported.'));
    }

    public function bookServiceItem(Request $request, Booking $booking, QuotationItem $quotationItem)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }
        if ($booking->isFinal()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking is final and cannot be edited.'));
        }
        if ((int) $quotationItem->quotation_id !== (int) $booking->quotation_id) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Selected service item does not belong to this booking quotation.'));
        }

        if ($quotationItem->isHotelService()) {
            $quotationItem->loadMissing('serviceable.hotel');

            return $this->bookHotelStay($request, $booking, $quotationItem);
        }

        $existingBookingItem = $booking->items()
            ->withCount('bookingLogs')
            ->where('quotation_item_id', $quotationItem->id)
            ->first();
        if ($existingBookingItem
            && (int) ($existingBookingItem->booking_logs_count ?? 0) > 0
            && (string) $existingBookingItem->status !== BookingItem::STATUS_CANCELLED
        ) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('success', ui_phrase('Service item is already booked.'));
        }

        $isTouristAttraction = class_basename((string) $quotationItem->serviceable_type) === 'TouristAttraction';
        $validated = $request->validate([
            'vendor_provider_item_name' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'contact_channel' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:50'],
            'contact_value' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'contacted_person_name' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'service_date' => ['required', 'date'],
            'confirmation_number' => ['required', 'string', 'max:255'],
            'pax_adult' => ['required', 'integer', 'min:0'],
            'pax_child' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($existingBookingItem) {
            $bookingItem = $existingBookingItem;
            if (empty($bookingItem->cancellation_policy_snapshot)) {
                $bookingItem->update([
                    'cancellation_policy_snapshot' => $this->buildCancellationPolicySnapshot($quotationItem),
                ]);
            }
        } else {
            $qty = max(1, (int) ($quotationItem->qty ?? 1));
            $unitPrice = max(0, (float) ($quotationItem->unit_price ?? 0));
            $bookingItem = $booking->items()->create([
                'quotation_item_id' => $quotationItem->id,
                'description' => trim((string) ($quotationItem->description ?? '')),
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'total' => $qty * $unitPrice,
                'serviceable_type' => $quotationItem->serviceable_type,
                'serviceable_id' => $quotationItem->serviceable_id,
                'day_number' => $quotationItem->day_number,
                'service_date' => BookingServiceDateResolver::resolve(
                    $booking->travel_date,
                    $quotationItem->day_number,
                    $quotationItem->service_date
                )?->toDateString(),
                'serviceable_meta' => is_array($quotationItem->serviceable_meta ?? null) ? $quotationItem->serviceable_meta : null,
                'cancellation_policy_snapshot' => $this->buildCancellationPolicySnapshot($quotationItem),
            ]);

            if ((string) ($quotationItem->status ?? '') === QuotationItem::STATUS_ADDED_AFTER_APPROVAL) {
                $adjustment = $this->bookingAdjustmentService->createAddItemFromQuotationItem($booking, $bookingItem, $quotationItem);
                if ($adjustment) {
                    $booking->logActivity('adjustment.auto_add_item_created', $booking, [
                        'booking_item_id' => $bookingItem->id,
                        'adjustment_id' => $adjustment->id,
                        'adjustment_number' => $adjustment->adjustment_number,
                    ]);
                }
            }
        }

        $replacedSourceItem = QuotationItem::query()
            ->where('replaced_by_item_id', (int) $quotationItem->id)
            ->first();
        if ($replacedSourceItem) {
            $adjustment = $this->bookingAdjustmentService->createReplaceItem($booking, $bookingItem, $replacedSourceItem);
            if ($adjustment) {
                $booking->logActivity('adjustment.auto_replace_item_created', $booking, [
                    'booking_item_id' => $bookingItem->id,
                    'adjustment_id' => $adjustment->id,
                    'adjustment_number' => $adjustment->adjustment_number,
                    'old_quotation_item_id' => $replacedSourceItem->id,
                ]);
            }
        }

        $bookingItem->bookingLogs()->create([
            'booked_at' => now(),
            'vendor_provider_item_name' => trim((string) ($validated['vendor_provider_item_name'] ?? '')) ?: null,
            'contact_channel' => trim((string) ($validated['contact_channel'] ?? '')) ?: null,
            'contact_value' => trim((string) ($validated['contact_value'] ?? '')) ?: null,
            'contacted_person_name' => trim((string) ($validated['contacted_person_name'] ?? '')) ?: null,
            'service_date' => ! empty($validated['service_date']) ? $validated['service_date'] : null,
            'confirmation_number' => trim((string) ($validated['confirmation_number'] ?? '')) ?: null,
            'pax_adult' => max(0, (int) ($validated['pax_adult'] ?? 0)),
            'pax_child' => max(0, (int) ($validated['pax_child'] ?? 0)),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'created_by' => auth()->id(),
        ]);
        $bookingItem->update([
            'status' => BookingItem::STATUS_BOOKED,
            'vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_PENDING,
            'vendor_confirmed_at' => null,
            'vendor_confirmed_by' => null,
            'vendor_unavailable_reason' => null,
            'dispatch_status' => BookingItem::DISPATCH_PENDING,
            'issue_note' => null,
            'cancellation_fee' => 0,
            'cancellation_fee_calculated' => 0,
            'cancellation_fee_overridden' => false,
            'cancelled_at' => null,
        ]);
        $bookingItem->loadMissing(['serviceable', 'booking.items', 'booking.quotation.inquiry.customer', 'booking.quotation.itinerary']);
        try {
            $this->syncBookingItemVoucherAndProforma($bookingItem->fresh(), 'service_booking');
        } catch (\Throwable $exception) {
            report($exception);
            $this->syncProviderContactFromBookingInput($quotationItem, $validated);

            return redirect()
                ->route('bookings.edit', $booking)
                ->with('warning', ui_phrase('Service was booked successfully, but voucher or proforma invoice generation needs to be retried.'));
        }
        $this->syncProviderContactFromBookingInput($quotationItem, $validated);

        $successMessage = $bookingItem->fresh()->isVendorConfirmed()
            ? 'Service booked and vendor confirmation already exists. Voucher eligibility has been checked.'
            : 'Service item booked successfully. Voucher will be generated after vendor confirmation.';

        return redirect()
            ->route('bookings.edit', $booking)
            ->with('success', ui_phrase($successMessage));
    }

    /**
     * Book all unbooked quotation items that reference the same service in one vendor interaction.
     * Individual BookingItems and dated BookingLogs remain separate for operational tracking.
     */
    public function bookServiceGroup(Request $request, Booking $booking, QuotationItem $quotationItem)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }
        if ($booking->isFinal() || $booking->isCancelled()) {
            return redirect()->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Booking is final and cannot be edited.'));
        }
        if ((int) $quotationItem->quotation_id !== (int) $booking->quotation_id) {
            abort(404);
        }
        if ($quotationItem->isHotelService()) {
            return redirect()->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Hotel services must use the hotel stay booking process.'));
        }

        $isTouristAttraction = class_basename((string) $quotationItem->serviceable_type) === 'TouristAttraction';
        $validated = $request->validate([
            'vendor_provider_item_name' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'contact_channel' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:50'],
            'contact_value' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'contacted_person_name' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'confirmation_number' => ['required', 'string', 'max:255'],
            'pax_adult' => ['required', 'integer', 'min:0'],
            'pax_child' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $groupItems = $booking->quotation->items()
            ->where('serviceable_type', (string) $quotationItem->serviceable_type)
            ->where('serviceable_id', (int) $quotationItem->serviceable_id)
            ->with('serviceable')
            ->orderBy('day_number')
            ->orderBy('id')
            ->get();

        if ($groupItems->count() < 2) {
            return redirect()->route('bookings.edit', $booking)
                ->with('error', ui_phrase('This service group no longer contains multiple items. Please refresh and try again.'));
        }

        $bookedItems = DB::transaction(function () use ($booking, $groupItems, $validated) {
            Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $lockedItems = $booking->items()
                ->whereIn('quotation_item_id', $groupItems->pluck('id'))
                ->withCount('bookingLogs')
                ->lockForUpdate()
                ->get()
                ->keyBy('quotation_item_id');

            $itemsToBook = $groupItems->filter(function (QuotationItem $source) use ($lockedItems): bool {
                $existing = $lockedItems->get($source->id);
                if (! $existing) {
                    return true;
                }

                return (string) $existing->status === BookingItem::STATUS_CANCELLED
                    || (
                        (int) ($existing->booking_logs_count ?? 0) === 0
                        && ! in_array((string) $existing->status, [
                            BookingItem::STATUS_BOOKED,
                            BookingItem::STATUS_USED,
                            BookingItem::STATUS_NOT_USED,
                        ], true)
                    );
            })->values();

            $booked = collect();
            foreach ($itemsToBook as $source) {
                $bookingItem = $lockedItems->get($source->id);
                if (! $bookingItem) {
                    $qty = max(1, (int) ($source->qty ?? 1));
                    $unitPrice = max(0, (float) ($source->unit_price ?? 0));
                    $bookingItem = $booking->items()->create([
                        'quotation_item_id' => $source->id,
                        'description' => trim((string) ($source->description ?? '')),
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'total' => $qty * $unitPrice,
                        'serviceable_type' => $source->serviceable_type,
                        'serviceable_id' => $source->serviceable_id,
                        'vendor_id' => (int) ($source->serviceable?->vendor_id ?? 0) ?: null,
                        'day_number' => $source->day_number,
                        'service_date' => BookingServiceDateResolver::resolve(
                            $booking->travel_date,
                            $source->day_number,
                            $source->service_date
                        )?->toDateString(),
                        'serviceable_meta' => is_array($source->serviceable_meta ?? null) ? $source->serviceable_meta : null,
                        'cancellation_policy_snapshot' => $this->buildCancellationPolicySnapshot($source),
                    ]);
                } elseif (empty($bookingItem->cancellation_policy_snapshot)) {
                    $bookingItem->update([
                        'cancellation_policy_snapshot' => $this->buildCancellationPolicySnapshot($source),
                    ]);
                }

                if ((string) ($source->status ?? '') === QuotationItem::STATUS_ADDED_AFTER_APPROVAL && ! $lockedItems->has($source->id)) {
                    $adjustment = $this->bookingAdjustmentService->createAddItemFromQuotationItem($booking, $bookingItem, $source);
                    if ($adjustment) {
                        $booking->logActivity('adjustment.auto_add_item_created', $booking, [
                            'booking_item_id' => $bookingItem->id,
                            'adjustment_id' => $adjustment->id,
                            'adjustment_number' => $adjustment->adjustment_number,
                        ]);
                    }
                }

                $replacedSourceItem = QuotationItem::query()
                    ->where('replaced_by_item_id', (int) $source->id)
                    ->first();
                if ($replacedSourceItem) {
                    $adjustment = $this->bookingAdjustmentService->createReplaceItem($booking, $bookingItem, $replacedSourceItem);
                    if ($adjustment) {
                        $booking->logActivity('adjustment.auto_replace_item_created', $booking, [
                            'booking_item_id' => $bookingItem->id,
                            'adjustment_id' => $adjustment->id,
                            'adjustment_number' => $adjustment->adjustment_number,
                            'old_quotation_item_id' => $replacedSourceItem->id,
                        ]);
                    }
                }

                $bookingItem->bookingLogs()->create([
                    'booked_at' => now(),
                    'vendor_provider_item_name' => trim((string) ($validated['vendor_provider_item_name'] ?? '')) ?: null,
                    'contact_channel' => trim((string) ($validated['contact_channel'] ?? '')) ?: null,
                    'contact_value' => trim((string) ($validated['contact_value'] ?? '')) ?: null,
                    'contacted_person_name' => trim((string) ($validated['contacted_person_name'] ?? '')) ?: null,
                    'service_date' => BookingServiceDateResolver::resolve(
                        $booking->travel_date,
                        $source->day_number,
                        $source->service_date
                    )?->toDateString(),
                    'confirmation_number' => trim((string) $validated['confirmation_number']),
                    'pax_adult' => max(0, (int) $validated['pax_adult']),
                    'pax_child' => max(0, (int) $validated['pax_child']),
                    'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                    'created_by' => auth()->id(),
                ]);

                $bookingItem->update([
                    'status' => BookingItem::STATUS_BOOKED,
                    'vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_PENDING,
                    'vendor_confirmed_at' => null,
                    'vendor_confirmed_by' => null,
                    'vendor_unavailable_reason' => null,
                    'dispatch_status' => BookingItem::DISPATCH_PENDING,
                    'issue_note' => null,
                    'cancellation_fee' => 0,
                    'cancellation_fee_calculated' => 0,
                    'cancellation_fee_overridden' => false,
                    'cancelled_at' => null,
                ]);
                $booked->push($bookingItem->fresh());
            }

            if ($booked->isNotEmpty()) {
                $booking->logActivity('operation.service_group_booked', $booking, [
                    'serviceable_type' => (string) $groupItems->first()->serviceable_type,
                    'serviceable_id' => (int) $groupItems->first()->serviceable_id,
                    'booking_item_ids' => $booked->pluck('id')->all(),
                    'service_count' => $booked->count(),
                    'confirmation_number' => trim((string) $validated['confirmation_number']),
                ]);
            }

            return $booked;
        });

        if ($bookedItems->isEmpty()) {
            return redirect()->route('bookings.edit', $booking)
                ->with('success', ui_phrase('All items in this service group have already been booked.'));
        }

        $voucherRetryNeeded = false;
        foreach ($bookedItems as $bookingItem) {
            try {
                $this->syncBookingItemVoucherAndProforma($bookingItem->fresh(), 'service_group_booking');
            } catch (\Throwable $exception) {
                report($exception);
                $voucherRetryNeeded = true;
            }
            $source = $groupItems->firstWhere('id', (int) $bookingItem->quotation_item_id);
            if ($source) {
                $this->syncProviderContactFromBookingInput($source, $validated);
            }
        }

        $message = $bookedItems->count() . ' service item(s) booked together in one vendor booking.';
        return redirect()->route('bookings.edit', $booking)
            ->with($voucherRetryNeeded ? 'warning' : 'success', ui_phrase($voucherRetryNeeded
                ? $message . ' Voucher or proforma invoice generation needs to be retried.'
                : $message . ' Voucher eligibility has been checked for every item.'));
    }

    private function bookHotelStay(Request $request, Booking $booking, QuotationItem $quotationItem)
    {
        $hotelId = (int) ($quotationItem->serviceable?->hotels_id ?? 0);
        if ($hotelId <= 0) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Hotel information is missing for this service item.'));
        }

        $validated = $request->validate([
            'vendor_provider_item_name' => ['required', 'string', 'max:255'],
            'contact_channel' => ['required', 'string', 'max:50'],
            'contact_value' => ['required', 'string', 'max:255'],
            'contacted_person_name' => ['required', 'string', 'max:255'],
            'hotel_confirmation_number' => ['required', 'string', 'max:255'],
            'pax_adult' => ['required', 'integer', 'min:0'],
            'pax_child' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $hotelConfirmationNumber = trim((string) ($validated['hotel_confirmation_number'] ?? ''));
        $hotelConfirmationNumber = $hotelConfirmationNumber !== '' ? $hotelConfirmationNumber : null;

        $hotelItems = $booking->quotation->items()
            ->where('serviceable_type', (new HotelRoom)->getMorphClass())
            ->with('serviceable.hotel')
            ->get()
            ->filter(fn (QuotationItem $item) => $item->isHotelService()
                && (int) ($item->serviceable?->hotels_id ?? 0) === $hotelId)
            ->sortBy(fn (QuotationItem $item) => sprintf('%08d-%08d', (int) ($item->day_number ?? 0), (int) $item->id))
            ->values();

        $bookingItems = $booking->items()
            ->whereIn('quotation_item_id', $hotelItems->pluck('id')->all())
            ->withCount('bookingLogs')
            ->get()
            ->keyBy('quotation_item_id');

        $itemsToBook = $hotelItems->filter(function (QuotationItem $item) use ($bookingItems) {
            $existing = $bookingItems->get($item->id);
            if ($existing && (string) $existing->status !== BookingItem::STATUS_CANCELLED && (
                (int) ($existing->booking_logs_count ?? 0) > 0
                || in_array((string) $existing->status, [
                    BookingItem::STATUS_BOOKED,
                    BookingItem::STATUS_USED,
                    BookingItem::STATUS_NOT_USED,
                ], true)
            )) {
                return false;
            }

            return true;
        })->values();

        if ($itemsToBook->isEmpty()) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('success', ui_phrase('All services for this hotel have already been booked.'));
        }

        $createdBookingItems = DB::transaction(function () use (
            $booking,
            $hotelItems,
            $validated,
            $hotelConfirmationNumber
        ) {
            Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

            $lockedBookingItems = $booking->items()
                ->whereIn('quotation_item_id', $hotelItems->pluck('id')->all())
                ->withCount('bookingLogs')
                ->lockForUpdate()
                ->get()
                ->keyBy('quotation_item_id');

            $itemsToBook = $hotelItems->filter(function (QuotationItem $item) use ($lockedBookingItems) {
                $existing = $lockedBookingItems->get($item->id);
                return ! $existing
                    || (string) $existing->status === BookingItem::STATUS_CANCELLED
                    || (
                        (int) ($existing->booking_logs_count ?? 0) === 0
                        && ! in_array((string) $existing->status, [
                            BookingItem::STATUS_BOOKED,
                            BookingItem::STATUS_USED,
                            BookingItem::STATUS_NOT_USED,
                        ], true)
                    );
            })->values();

            $booked = collect();

            foreach ($itemsToBook as $hotelQuotationItem) {
                $bookingItem = $lockedBookingItems->get($hotelQuotationItem->id);

                if (! $bookingItem) {
                    $qty = max(1, (int) ($hotelQuotationItem->qty ?? 1));
                    $unitPrice = max(0, (float) ($hotelQuotationItem->unit_price ?? 0));
                    $bookingItem = $booking->items()->create([
                        'quotation_item_id' => $hotelQuotationItem->id,
                        'description' => trim((string) ($hotelQuotationItem->description ?? '')),
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'total' => $qty * $unitPrice,
                        'serviceable_type' => $hotelQuotationItem->serviceable_type,
                        'serviceable_id' => $hotelQuotationItem->serviceable_id,
                        'day_number' => $hotelQuotationItem->day_number,
                        'service_date' => BookingServiceDateResolver::resolve(
                            $booking->travel_date,
                            $hotelQuotationItem->day_number,
                            $hotelQuotationItem->service_date
                        )?->toDateString(),
                        'serviceable_meta' => is_array($hotelQuotationItem->serviceable_meta ?? null) ? $hotelQuotationItem->serviceable_meta : null,
                        'cancellation_policy_snapshot' => $this->buildCancellationPolicySnapshot($hotelQuotationItem),
                    ]);
                } elseif (empty($bookingItem->cancellation_policy_snapshot)) {
                    $bookingItem->update([
                        'cancellation_policy_snapshot' => $this->buildCancellationPolicySnapshot($hotelQuotationItem),
                    ]);
                }

                $dayNumber = max(1, (int) ($hotelQuotationItem->day_number ?? 1));
                $serviceDate = BookingServiceDateResolver::resolve(
                    $booking->travel_date,
                    $hotelQuotationItem->day_number,
                    $hotelQuotationItem->service_date
                )?->toDateString();

                $bookingItem->bookingLogs()->create([
                    'booked_at' => now(),
                    'vendor_provider_item_name' => trim((string) $validated['vendor_provider_item_name']),
                    'contact_channel' => trim((string) $validated['contact_channel']),
                    'contact_value' => trim((string) $validated['contact_value']),
                    'contacted_person_name' => trim((string) $validated['contacted_person_name']),
                    'service_date' => $serviceDate,
                    'confirmation_number' => $hotelConfirmationNumber,
                    'pax_adult' => max(0, (int) $validated['pax_adult']),
                    'pax_child' => max(0, (int) $validated['pax_child']),
                    'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                    'created_by' => auth()->id(),
                ]);

                $bookingItem->update([
                    'status' => BookingItem::STATUS_BOOKED,
                    'vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_PENDING,
                    'vendor_confirmed_at' => null,
                    'vendor_confirmed_by' => null,
                    'vendor_unavailable_reason' => null,
                    'hotel_confirmation_number' => $hotelConfirmationNumber,
                    'dispatch_status' => BookingItem::DISPATCH_PENDING,
                    'issue_note' => null,
                    'cancellation_fee' => 0,
                    'cancellation_fee_calculated' => 0,
                    'cancellation_fee_overridden' => false,
                    'cancelled_at' => null,
                ]);

                $booked->push($bookingItem->fresh());
            }

            $booking->logActivity('operation.hotel_stay_booked', $booking, [
                'hotel_id' => (int) ($itemsToBook->first()?->serviceable?->hotels_id ?? 0),
                'hotel_confirmation_number' => $hotelConfirmationNumber,
                'booking_item_ids' => $booked->pluck('id')->all(),
                'service_count' => $booked->count(),
            ]);

            return $booked;
        });

        if ($createdBookingItems->isEmpty()) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('success', ui_phrase('All services for this hotel have already been booked.'));
        }

        $voucherRetryNeeded = false;
        foreach ($createdBookingItems as $bookingItem) {
            try {
                $this->syncBookingItemVoucherAndProforma($bookingItem->fresh(), 'hotel_stay_booking');
            } catch (\Throwable $exception) {
                report($exception);
                $voucherRetryNeeded = true;
            }
        }

        $message = $createdBookingItems->count() . ' hotel service item(s) booked successfully with one Hotel Confirmation Number.';
        return redirect()
            ->route('bookings.edit', $booking)
            ->with($voucherRetryNeeded ? 'warning' : 'success', ui_phrase($voucherRetryNeeded
                ? $message . ' Voucher or proforma invoice generation needs to be retried.'
                : $message . ' Vouchers have been checked for all booked nights.'));
    }

    public function updateServiceItem(Request $request, Booking $booking, QuotationItem $quotationItem)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }
        if ($booking->isFinal()) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase('Booking is final and cannot be edited.'));
        }
        if ((int) $quotationItem->quotation_id !== (int) $booking->quotation_id) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Selected service item does not belong to this booking quotation.'));
        }

        $bookingItem = $booking->items()
            ->with(['bookingLogs' => fn ($q) => $q->latest('booked_at')])
            ->where('quotation_item_id', $quotationItem->id)
            ->first();

        if (! $bookingItem) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Service item booking data was not found.'));
        }

        $latestLog = $bookingItem->bookingLogs->first();
        if (! $latestLog) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Service item booking data was not found.'));
        }

        $isTouristAttraction = class_basename((string) $quotationItem->serviceable_type) === 'TouristAttraction';
        $validated = $request->validate([
            'vendor_provider_item_name' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'contact_channel' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:50'],
            'contact_value' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'contacted_person_name' => [$isTouristAttraction ? 'nullable' : 'required', 'string', 'max:255'],
            'service_date' => ['required', 'date'],
            'confirmation_number' => ['required', 'string', 'max:255'],
            'pax_adult' => ['required', 'integer', 'min:0'],
            'pax_child' => ['required', 'integer', 'min:0'],
        ]);

        $latestLog->update([
            'vendor_provider_item_name' => trim((string) ($validated['vendor_provider_item_name'] ?? '')) ?: null,
            'contact_channel' => trim((string) ($validated['contact_channel'] ?? '')) ?: null,
            'contact_value' => trim((string) ($validated['contact_value'] ?? '')) ?: null,
            'contacted_person_name' => trim((string) ($validated['contacted_person_name'] ?? '')) ?: null,
            'service_date' => ! empty($validated['service_date']) ? $validated['service_date'] : null,
            'confirmation_number' => trim((string) ($validated['confirmation_number'] ?? '')) ?: null,
            'pax_adult' => max(0, (int) ($validated['pax_adult'] ?? 0)),
            'pax_child' => max(0, (int) ($validated['pax_child'] ?? 0)),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ]);
        if ((string) ($bookingItem->status ?? '') === BookingItem::STATUS_CANCELLED) {
            $bookingItem->update([
                'status' => BookingItem::STATUS_BOOKED,
                'cancellation_fee' => 0,
                'cancellation_fee_calculated' => 0,
                'cancellation_fee_overridden' => false,
                'cancelled_at' => null,
            ]);
        }

        $bookingItem->loadMissing(['serviceable', 'booking.items', 'booking.quotation.inquiry.customer', 'booking.quotation.itinerary']);
        if ($bookingItem->isVendorConfirmed()) {
            $this->voucherService->generateOrRefresh($bookingItem);
        }
        $this->syncProviderContactFromBookingInput($quotationItem, $validated);
        $this->bookingLifecycleService->advanceIfReady($booking, 'service_item_updated');

        return redirect()
            ->route('bookings.edit', $booking)
            ->with('success', ui_phrase('Service item booking updated successfully.'));
    }

    public function cancelServiceItem(Request $request, Booking $booking, QuotationItem $quotationItem)
    {
        if (! $this->canManageBooking($booking, 'update')) {
            return $this->denyBookingMutation($booking);
        }
        if ($booking->isFinal() || (string) $booking->status === 'cancelled') {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', ui_phrase('Cancelled or closed booking cannot be changed.'));
        }
        if ((int) $quotationItem->quotation_id !== (int) $booking->quotation_id) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Selected service item does not belong to this booking quotation.'));
        }

        $bookingItem = $booking->items()
            ->where('quotation_item_id', $quotationItem->id)
            ->first();

        if (! $bookingItem) {
            return redirect()
                ->route('bookings.edit', $booking)
                ->with('error', ui_phrase('Service item booking data was not found.'));
        }

        $booking->loadMissing('quotation');
        $bookingCurrencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
        $bookingExchangeRate = $bookingCurrencyCode === 'IDR'
            ? 1.0
            : max(0.00000001, (float) ($booking->quotation?->exchange_rate_to_idr ?? 1));

        $validated = $request->validate([
            'cancellation_fee_type' => ['nullable', 'in:nominal,percent'],
            'cancellation_fee' => ['nullable', 'numeric', 'min:0'],
            'cancellation_policy_text' => ['nullable', 'string'],
        ]);

        $cancelledAt = now();
        $policyResult = $this->cancellationPolicyService->resolveCancellation($bookingItem, $cancelledAt);
        $policyMatched = (bool) ($policyResult['matched'] ?? false);

        $feeType = (string) ($validated['cancellation_fee_type'] ?? '');
        $feeInput = (float) ($validated['cancellation_fee'] ?? 0);
        $isManualFallback = ! $policyMatched;

        if ($isManualFallback) {
            if (! in_array($feeType, ['nominal', 'percent'], true)) {
                return redirect()
                    ->route('bookings.edit', $booking)
                    ->withErrors(['cancellation_fee_type' => ui_phrase('Cancellation fee type is required when no active policy is found.')]);
            }
            $feeInput = max(0, $feeInput);
        }

        $itemTotal = max(0, (float) ($bookingItem->total ?? 0));
        $finalFee = $policyMatched
            ? max(0, (float) ($policyResult['fee'] ?? 0))
            : ($feeType === 'percent'
                ? round($itemTotal * ($feeInput / 100), 2)
                : round($feeInput * $bookingExchangeRate, 2));

        DB::transaction(function () use ($booking, $bookingItem, $finalFee, $isManualFallback, $cancelledAt, $policyResult, $feeType, $feeInput): void {
            $bookingItem->update([
                'status' => BookingItem::STATUS_CANCELLED,
                'vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_CANCELLED,
                'cancellation_fee' => $finalFee,
                'cancellation_fee_calculated' => $finalFee,
                'cancellation_fee_overridden' => $isManualFallback,
                'cancelled_at' => $cancelledAt,
                'cancellation_policy_snapshot' => $this->buildCancellationSnapshotPayload($bookingItem, $booking, $policyResult, $isManualFallback, $feeType, $feeInput, $finalFee),
            ]);

            $voucher = $bookingItem->voucher()->lockForUpdate()->first();
            if ($voucher && $voucher->status !== \App\Models\BookingItemVoucher::STATUS_USED) {
                $voucher->update([
                    'status' => \App\Models\BookingItemVoucher::STATUS_CANCELLED,
                    'updated_by' => auth()->id(),
                ]);
            }
        });
        $this->persistServiceCancellationPolicyTextIfMissing(
            $quotationItem,
            trim((string) ($validated['cancellation_policy_text'] ?? ''))
        );
        if ($isManualFallback) {
            $this->persistCancellationPolicyDefaultIfMissing($quotationItem, $booking, $feeType, $feeInput);
        }

        if ($finalFee > 0) {
            $adjustment = $this->bookingAdjustmentService->createCancellationFeeFromItem(
                $bookingItem,
                $finalFee,
                (string) data_get($policyResult, 'description', '')
            );
            if ($adjustment) {
                $booking->logActivity('adjustment.auto_cancellation_fee_created', $booking, [
                    'booking_item_id' => $bookingItem->id,
                    'adjustment_id' => $adjustment->id,
                    'adjustment_number' => $adjustment->adjustment_number,
                    'fee_amount' => $finalFee,
                ]);
            }
        }

        $this->bookingLifecycleService->advanceIfReady($booking, 'service_item_cancelled');

        return redirect()
            ->route('bookings.edit', $booking)
            ->with('success', ui_phrase('Service item cancelled successfully.'));
    }

    private function persistCancellationPolicyDefaultIfMissing(QuotationItem $quotationItem, Booking $booking, string $feeType, float $feeInput): void
    {
        [$serviceableType, $serviceableId, $policyName] = $this->resolveCancellationPolicyTarget($quotationItem);
        if ($serviceableType === '' || $serviceableId <= 0) {
            return;
        }

        $existingPolicy = ServiceCancellationPolicy::query()
            ->withCount('rules')
            ->where('serviceable_type', $serviceableType)
            ->where('serviceable_id', $serviceableId)
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if ($existingPolicy && (int) ($existingPolicy->rules_count ?? 0) > 0) {
            return;
        }

        $policy = $existingPolicy ?: new ServiceCancellationPolicy([
            'serviceable_type' => $serviceableType,
            'serviceable_id' => $serviceableId,
        ]);
        $policy->name = $policyName !== '' ? $policyName : ui_phrase('Default Cancellation Policy');
        $policy->is_active = true;
        $policy->save();

        $feeTypeNormalized = strtolower(trim($feeType)) === 'percent' ? 'percent' : 'fixed';
        $bookingCurrencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
        $bookingExchangeRate = $bookingCurrencyCode === 'IDR'
            ? 1.0
            : max(0.00000001, (float) ($booking->quotation?->exchange_rate_to_idr ?? 1));
        $feeValue = $feeTypeNormalized === 'percent'
            ? round(max(0, $feeInput), 2)
            : round(max(0, $feeInput) * $bookingExchangeRate, 2);

        $policy->rules()->delete();
        $policy->rules()->create([
            'min_days_before' => null,
            'max_days_before' => null,
            'fee_type' => $feeTypeNormalized,
            'fee_value' => $feeValue,
            'description' => ui_phrase('Default from booking cancellation input'),
            'sort_order' => 0,
        ]);
    }

    private function persistServiceCancellationPolicyTextIfMissing(QuotationItem $quotationItem, string $policyText): void
    {
        if ($policyText === '') {
            return;
        }

        $serviceable = $quotationItem->serviceable;
        if (! $serviceable) {
            return;
        }

        if ($serviceable instanceof HotelRoom) {
            $hotel = $serviceable->hotel;
            if ($hotel && trim((string) ($hotel->cancellation_policy ?? '')) === '') {
                $hotel->update(['cancellation_policy' => $policyText]);
            }

            return;
        }

        if (in_array('cancellation_policy', $serviceable->getFillable(), true)
            && trim((string) ($serviceable->cancellation_policy ?? '')) === '') {
            $serviceable->update(['cancellation_policy' => $policyText]);
        }
    }

    private function resolveCancellationPolicyTarget(QuotationItem $quotationItem): array
    {
        $serviceableType = (string) ($quotationItem->serviceable_type ?? '');
        $serviceableId = (int) ($quotationItem->serviceable_id ?? 0);
        $policyName = trim((string) ($quotationItem->description ?? ''));

        if ($serviceableType === '' || $serviceableId <= 0) {
            return ['', 0, $policyName];
        }

        if ($serviceableType === HotelRoom::class || class_basename($serviceableType) === 'HotelRoom') {
            $room = HotelRoom::query()->with('hotel:id,name')->find($serviceableId);
            $hotelId = (int) ($room?->hotel?->id ?? 0);
            if ($hotelId > 0) {
                $serviceableType = (new Hotel)->getMorphClass();
                $serviceableId = $hotelId;
                $policyName = trim((string) ($room?->hotel?->name ?? $policyName));
            }
        }

        return [$serviceableType, $serviceableId, $policyName];
    }

    private function buildCancellationPolicySnapshot(QuotationItem $quotationItem): ?array
    {
        [$serviceableType, $serviceableId] = $this->resolveCancellationPolicyTarget($quotationItem);
        if ($serviceableType === '' || $serviceableId <= 0) {
            return null;
        }

        $policy = ServiceCancellationPolicy::query()
            ->with('rules')
            ->where('serviceable_type', $serviceableType)
            ->where('serviceable_id', $serviceableId)
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if (! $policy) {
            return null;
        }

        return [
            'policy_id' => (int) $policy->id,
            'name' => (string) ($policy->name ?? ''),
            'rules' => $policy->rules->map(fn ($rule) => [
                'min_days_before' => $rule->min_days_before,
                'max_days_before' => $rule->max_days_before,
                'fee_type' => (string) ($rule->fee_type ?? 'fixed'),
                'fee_value' => (float) ($rule->fee_value ?? 0),
                'description' => (string) ($rule->description ?? ''),
                'sort_order' => (int) ($rule->sort_order ?? 0),
            ])->values()->all(),
        ];
    }

    private function buildCancellationSnapshotPayload(BookingItem $bookingItem, Booking $booking, array $policyResult, bool $manualFallback, string $manualFeeType, float $manualFeeValue, float $finalFee): array
    {
        $base = is_array($bookingItem->cancellation_policy_snapshot ?? null) ? $bookingItem->cancellation_policy_snapshot : [];

        $policy = $policyResult['policy'] ?? null;
        $base['applied'] = [
            'source' => $manualFallback ? 'manual' : 'policy',
            'calculated_fee' => (float) ($policyResult['fee'] ?? 0),
            'hours_before' => (int) ($policyResult['hours_before'] ?? 0),
            'reason' => (string) ($policyResult['reason'] ?? ''),
            'applied_at' => now()->toIso8601String(),
            'manual_fee_type' => $manualFallback ? $manualFeeType : null,
            'manual_fee_value' => $manualFallback ? $manualFeeValue : null,
            'manual_fee_currency_code' => $manualFallback ? strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')) : null,
            'manual_fee_exchange_rate_to_idr' => $manualFallback ? max(0.00000001, (float) ($booking->quotation?->exchange_rate_to_idr ?? 1)) : null,
            'manual_fee_amount_idr' => $manualFallback ? round($finalFee, 2) : null,
            'policy' => $policy ? [
                'id' => (int) $policy->id,
                'name' => (string) ($policy->name ?? ''),
                'season_type' => (string) ($policy->season_type ?? ''),
                'start_date' => optional($policy->start_date)->format('Y-m-d'),
                'end_date' => optional($policy->end_date)->format('Y-m-d'),
                'cancel_before_hours' => $policy->cancel_before_hours !== null ? (int) $policy->cancel_before_hours : null,
                'fee_type' => (string) ($policy->fee_type ?? ''),
                'fee_value' => (float) ($policy->fee_value ?? 0),
                'description' => (string) ($policy->description ?? ''),
            ] : null,
        ];

        return $base;
    }

    private function syncProviderContactFromBookingInput(QuotationItem $quotationItem, array $validated): void
    {
        $serviceable = $quotationItem->serviceable;
        if (! $serviceable) {
            return;
        }

        $channel = strtolower(trim((string) ($validated['contact_channel'] ?? '')));
        $contactValue = trim((string) ($validated['contact_value'] ?? ''));
        $contactPerson = trim((string) ($validated['contacted_person_name'] ?? ''));

        if (method_exists($serviceable, 'vendor') && $serviceable->vendor) {
            $vendor = $serviceable->vendor;
            $patch = [];
            if ($contactPerson !== '') {
                $patch['contact_name'] = $contactPerson;
            }
            if ($contactValue !== '') {
                if ($channel === 'email') {
                    $patch['contact_email'] = $contactValue;
                } elseif (in_array($channel, ['phone', 'whatsapp', 'wechat'], true)) {
                    $patch['contact_phone'] = $contactValue;
                } elseif ($channel === 'other' && filter_var($contactValue, FILTER_VALIDATE_URL)) {
                    $patch['website'] = $contactValue;
                }
            }
            if (! empty($patch)) {
                $vendor->update($patch);
            }

            return;
        }

        if (method_exists($serviceable, 'hotel') && $serviceable->hotel) {
            $hotel = $serviceable->hotel;
            $patch = [];
            if ($contactPerson !== '') {
                $patch['contact_person'] = $contactPerson;
            }
            if ($contactValue !== '') {
                if (in_array($channel, ['phone', 'whatsapp', 'wechat'], true)) {
                    $patch['phone'] = $contactValue;
                } elseif ($channel === 'other' && filter_var($contactValue, FILTER_VALIDATE_URL)) {
                    $patch['web'] = $contactValue;
                }
            }
            if (! empty($patch)) {
                $hotel->update($patch);
            }
        }
    }

    private function canManageBooking(Booking $booking, string $ability = 'update'): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if (! in_array($ability, ['update', 'delete'], true)) {
            $ability = 'update';
        }

        if (! $user->can($ability, $booking)) {
            return false;
        }

        $inquiry = $booking->quotation?->inquiry;
        if (! $inquiry) {
            return true;
        }

        return $this->inquiryHandlerMatchesUser($inquiry, (int) $user->id);
    }

    private function denyBookingMutation(Booking $booking)
    {
        return redirect()
            ->route('bookings.show', $booking)
            ->with('error', ui_phrase('You do not have permission to modify this booking.'));
    }

    public function exportCsv(): StreamedResponse
    {
        $query = Booking::query()->with(['quotation.inquiry.customer']);

        $this->applyBookingIndexFilters($query);

        $bookings = $query->latest()->get();

        return response()->streamDownload(function () use ($bookings) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'booking_number',
                'quotation_number',
                'customer_name',
                'travel_date',
                'status',
                'created_at',
            ]);

            foreach ($bookings as $booking) {
                fputcsv($handle, [
                    $booking->booking_number,
                    $booking->quotation->quotation_number ?? '',
                    $booking->quotation?->inquiry?->customer?->name ?? '',
                    optional($booking->travel_date)->format('Y-m-d'),
                    $booking->status,
                    optional($booking->created_at)->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($handle);
        }, 'bookings-export.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    private function generateBookingNumber(): string
    {
        do {
            $number = 'BK-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        } while (Booking::query()->where('booking_number', $number)->exists());

        return $number;
    }

    private function eligibleQuotationQuery(?int $ignoreBookingId = null)
    {
        $user = auth()->user();
        $query = Quotation::query()
            ->with(['inquiry.customer', 'items'])
            ->whereIn('status', [Quotation::STATUS_CUSTOMER_APPROVED, 'approved'])
            ->whereIn('validation_status', ['valid', 'validated'])
            ->whereHas('items')
            ->orderByDesc('approved_at')
            ->orderByDesc('created_at');

        if ($user) {
            $query->whereHas('inquiry', function ($inquiryQuery) use ($user): void {
                $this->applyInquiryHandlerScope($inquiryQuery, (int) $user->id, 'inquiries');
            });
        }

        $this->applyNoActiveBookingInRevisionChain($query, $ignoreBookingId);

        return $query;
    }

    private function applyNoActiveBookingInRevisionChain($query, ?int $ignoreBookingId = null): void
    {
        $query->whereNotExists(function ($subQuery) use ($ignoreBookingId): void {
            $subQuery->selectRaw('1')
                ->from('bookings as b')
                ->join('quotations as q2', 'q2.id', '=', 'b.quotation_id')
                ->whereRaw('COALESCE(q2.revision_of_id, q2.id) = COALESCE(quotations.revision_of_id, quotations.id)')
                ->whereNotIn('b.status', ['cancelled', Booking::FINAL_STATUS]);

            if ($ignoreBookingId) {
                $subQuery->where('b.id', '!=', $ignoreBookingId);
            }
        });
    }

    private function loadQuotationServiceableRelations(\Illuminate\Support\Collection $quotations): void
    {
        foreach ($quotations as $quotation) {
            $quotation->items->loadMorph('serviceable', [
                Activity::class => ['vendor'],
                FoodBeverage::class => ['vendor'],
                IslandTransfer::class => ['vendor'],
                TransportUnit::class => ['vendor'],
                HotelRoom::class => ['hotel'],
            ]);
        }
    }

    private function buildFallbackPolicyRulesMap(Booking $booking): array
    {
        $quotationItems = ($booking->quotation?->items ?? collect())
            ->filter(fn ($item) => (string) ($item->itinerary_item_type ?? '') !== 'manual')
            ->values();
        if ($quotationItems->isEmpty()) {
            return [];
        }

        $bookedItemsByQuotationItemId = $booking->items
            ->filter(fn ($item) => ! empty($item->quotation_item_id))
            ->keyBy('quotation_item_id');
        $policyTargets = [];
        foreach ($quotationItems as $quotationItem) {
            $mappedBookingItem = $bookedItemsByQuotationItemId->get($quotationItem->id);
            $mappedSnapshotRules = collect($mappedBookingItem?->cancellation_policy_snapshot['rules'] ?? []);
            if ($mappedSnapshotRules->isNotEmpty()) {
                continue;
            }

            $targetType = (string) ($quotationItem->serviceable_type ?? '');
            $targetId = (int) ($quotationItem->serviceable_id ?? 0);
            if ($targetType === '' || $targetId <= 0) {
                continue;
            }
            if ($targetType === HotelRoom::class || class_basename($targetType) === 'HotelRoom') {
                $hotelId = (int) ($quotationItem->serviceable?->hotel?->id ?? 0);
                if ($hotelId > 0) {
                    $targetType = (new Hotel)->getMorphClass();
                    $targetId = $hotelId;
                }
            }
            $policyTargets[$targetType.'#'.$targetId] = ['type' => $targetType, 'id' => $targetId];
        }

        if ($policyTargets === []) {
            return [];
        }

        $map = [];
        $fallbackPolicies = ServiceCancellationPolicy::query()
            ->with('rules')
            ->where('is_active', true)
            ->where(function ($query) use ($policyTargets) {
                foreach ($policyTargets as $target) {
                    $query->orWhere(function ($targetQuery) use ($target) {
                        $targetQuery
                            ->where('serviceable_type', (string) $target['type'])
                            ->where('serviceable_id', (int) $target['id']);
                    });
                }
            })
            ->latest('id')
            ->get()
            ->unique(fn ($policy) => (string) ($policy->serviceable_type ?? '').'#'.(int) ($policy->serviceable_id ?? 0));

        foreach ($fallbackPolicies as $policy) {
            $mapKey = (string) ($policy->serviceable_type ?? '').'#'.(int) ($policy->serviceable_id ?? 0);
            $map[$mapKey] = $policy->rules
                ->map(fn ($rule) => [
                    'min_days_before' => $rule->min_days_before,
                    'max_days_before' => $rule->max_days_before,
                    'fee_type' => (string) ($rule->fee_type ?? 'fixed'),
                    'fee_value' => (float) ($rule->fee_value ?? 0),
                    'description' => (string) ($rule->description ?? ''),
                ])
                ->values()
                ->all();
        }

        return $map;
    }

    private function syncBookingItems(Booking $booking, array $items): void
    {
        $rows = collect($items)
            ->map(function ($item): array {
                $qty = max(1, (int) ($item['qty'] ?? 1));
                // Booking edit submits hidden persisted values in canonical IDR.
                // Do not apply the quotation exchange rate again here.
                $unitPrice = max(0, (float) ($item['unit_price'] ?? 0));

                return [
                    'quotation_item_id' => ! empty($item['quotation_item_id']) ? (int) $item['quotation_item_id'] : null,
                    'description' => trim((string) ($item['description'] ?? '')),
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'total' => $qty * $unitPrice,
                    'status' => BookingItem::STATUS_ACTIVE,
                    'cancellation_fee' => 0,
                    'cancellation_fee_calculated' => 0,
                    'cancellation_fee_overridden' => false,
                    'cancelled_at' => null,
                    'cancellation_policy_snapshot' => null,
                    'serviceable_type' => $item['serviceable_type'] ?? null,
                    'serviceable_id' => ! empty($item['serviceable_id']) ? (int) $item['serviceable_id'] : null,
                    'day_number' => ! empty($item['day_number']) ? (int) $item['day_number'] : null,
                    'serviceable_meta' => is_array($item['serviceable_meta'] ?? null) ? $item['serviceable_meta'] : null,
                ];
            })
            ->filter(fn (array $row) => $row['description'] !== '')
            ->values();

        $booking->items()->delete();
        if ($rows->isNotEmpty()) {
            $booking->items()->createMany($rows->all());
            $booking->load(['items.serviceable', 'quotation.inquiry.customer', 'quotation.itinerary']);
            foreach ($booking->items as $bookingItem) {
                if ($bookingItem->status === BookingItem::STATUS_BOOKED && $bookingItem->isVendorConfirmed()) {
                    $this->voucherService->generateOrRefresh($bookingItem);
                }
            }
        }
    }

    /**
     * Synchronize the service-level booking/vendor-confirmation gates.
     * A voucher is generated only when BOTH states are satisfied, regardless
     * of which action happened first. Proforma eligibility is evaluated after
     * every successful transition.
     */
    private function syncBookingItemVoucherAndProforma(BookingItem $bookingItem, string $trigger): void
    {
        $bookingItem->loadMissing(['booking.items.voucher', 'booking.invoices', 'voucher']);

        if (
            (string) ($bookingItem->booking?->status ?? '') === 'cancelled'
            || $bookingItem->isCancelled()
            || $bookingItem->status !== BookingItem::STATUS_BOOKED
            || ! $bookingItem->isVendorConfirmed()
        ) {
            return;
        }

        $this->voucherService->generateOrRefresh($bookingItem);

        $booking = $bookingItem->booking?->fresh(['items.voucher', 'invoices']);
        if (! $booking) {
            return;
        }

        $invoice = $this->invoiceService->generateProformaForBooking($booking);
        if ($invoice) {
            $booking->logActivity('invoice.proforma_generated', $booking, [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'trigger' => $trigger,
            ]);
        }

        $this->bookingLifecycleService->advanceIfReady($booking, $trigger);
    }

    private function syncBookingItemsFromQuotation(Booking $booking, Quotation $quotation): void
    {
        $rows = $quotation->items
            ->map(function (QuotationItem $quotationItem) use ($booking): array {
                $qty = max(1, (int) ($quotationItem->qty ?? 1));
                $sellPrice = max(0, (float) ($quotationItem->unit_price ?? 0));
                $unitPrice = $sellPrice;
                $vendorId = (int) ($quotationItem->serviceable?->vendor_id ?? 0);

                return [
                    'quotation_item_id' => (int) $quotationItem->id,
                    'serviceable_type' => $quotationItem->serviceable_type,
                    'serviceable_id' => $quotationItem->serviceable_id,
                    'vendor_id' => $vendorId > 0 ? $vendorId : null,
                    'description' => trim((string) ($quotationItem->description ?? '')),
                    'service_date' => BookingServiceDateResolver::resolve(
                        $booking->travel_date,
                        $quotationItem->day_number,
                        $quotationItem->service_date
                    )?->toDateString(),
                    'qty' => $qty,
                    'sell_price' => $sellPrice,
                    'unit_price' => $unitPrice,
                    'contract_rate' => max(0, (float) ($quotationItem->contract_rate ?? 0)),
                    'markup_type' => (string) ($quotationItem->markup_type ?? 'fixed'),
                    'markup' => max(0, (float) ($quotationItem->markup ?? 0)),
                    'total' => $qty * $unitPrice,
                    'status' => BookingItem::STATUS_ACTIVE,
                    'vendor_confirmation_status' => BookingItem::VENDOR_CONFIRMATION_PENDING,
                    'dispatch_status' => BookingItem::DISPATCH_PENDING,
                    'cancellation_fee' => 0,
                    'cancellation_fee_calculated' => 0,
                    'cancellation_fee_overridden' => false,
                    'cancelled_at' => null,
                    'cancellation_policy_snapshot' => null,
                    'day_number' => ! empty($quotationItem->day_number) ? (int) $quotationItem->day_number : null,
                    'serviceable_meta' => is_array($quotationItem->serviceable_meta ?? null) ? $quotationItem->serviceable_meta : null,
                ];
            })
            ->filter(fn (array $row) => $row['description'] !== '')
            ->values();

        $booking->items()->delete();
        if ($rows->isNotEmpty()) {
            $booking->items()->createMany($rows->all());
        }
    }

    private function resolveAutoStatus(string $travelDate, ?string $currentStatus = null): string
    {
        if (in_array((string) $currentStatus, [Booking::FINAL_STATUS, 'cancelled'], true)) {
            return (string) $currentStatus;
        }
        if (trim((string) $currentStatus) !== '') {
            return (string) $currentStatus;
        }

        return 'created';
    }

    private function assertBookingEligibility(Quotation $quotation): void
    {
        $this->assertInquiryHandlerOwnership($quotation);

        if (! QuotationStatusNormalizer::isApproved((string) ($quotation->status ?? ''))) {
            throw ValidationException::withMessages([
                'quotation_id' => ui_phrase('Booking can only be created from an approved quotation.'),
            ]);
        }

        if (! in_array((string) ($quotation->validation_status ?? 'pending'), ['valid', 'validated'], true)) {
            throw ValidationException::withMessages([
                'quotation_id' => ui_phrase('Selected quotation validation must be 100% before booking.'),
            ]);
        }

        if (! $quotation->items()->exists()) {
            throw ValidationException::withMessages([
                'quotation_id' => ui_phrase('Selected quotation has no items to be booked.'),
            ]);
        }

        if ($quotation->booking()->exists()) {
            throw ValidationException::withMessages([
                'quotation_id' => ui_phrase('Each quotation can only be linked to one booking.'),
            ]);
        }
    }

    private function assertInquiryHandlerOwnership(Quotation $quotation): void
    {
        $user = auth()->user();
        if (! $user) {
            throw ValidationException::withMessages([
                'quotation_id' => ui_phrase('You do not have permission to handle this inquiry.'),
            ]);
        }

        $inquiry = $quotation->inquiry;
        if (! $inquiry) {
            return;
        }

        if (! $this->inquiryHandlerMatchesUser($inquiry, (int) $user->id)) {
            throw ValidationException::withMessages([
                'quotation_id' => ui_phrase('Inquiry is handled by another user.'),
            ]);
        }
    }

    private function assertNoActiveBookingInRevisionChain(Quotation $quotation): void
    {
        $rootId = (int) ($quotation->revision_of_id ?: $quotation->id);

        $hasActiveBooking = Booking::query()
            ->whereNotIn('status', ['cancelled', Booking::FINAL_STATUS])
            ->whereHas('quotation', function ($query) use ($rootId): void {
                $query->whereRaw('COALESCE(revision_of_id, id) = ?', [$rootId]);
            })
            ->exists();

        if ($hasActiveBooking) {
            throw ValidationException::withMessages([
                'quotation_id' => ui_phrase('Another active booking already exists for this quotation revision chain.'),
            ]);
        }
    }

    private function applyBookingSnapshotPayload(array &$validated): void
    {
        $quotationId = (int) ($validated['quotation_id'] ?? 0);
        if ($quotationId <= 0) {
            return;
        }

        $quotation = Quotation::query()
            ->with(['itinerary.destination'])
            ->find($quotationId);
        if (! $quotation) {
            return;
        }

        $pax = $this->bookingSnapshotService->resolvePaxSnapshot(
            $quotation,
            isset($validated['pax_adult']) ? (int) $validated['pax_adult'] : null,
            isset($validated['pax_child']) ? (int) $validated['pax_child'] : null
        );
        $validated['pax_adult'] = (int) $pax['pax_adult'];
        $validated['pax_child'] = (int) $pax['pax_child'];
        $validated['itinerary_snapshot'] = $this->bookingSnapshotService->resolveItinerarySnapshot($quotation);
    }

    private function applyBookingIndexFilters(\Illuminate\Database\Eloquent\Builder $query, bool $includeStatus = true, bool $includeStage = true): void
    {
        $query->when(request('q'), function ($q) {
            $term = trim((string) request('q'));
            if (mb_strlen($term) < 3) {
                return;
            }

            $q->where(function ($nested) use ($term) {
                $nested->where('booking_number', 'like', "%{$term}%")
                    ->orWhereHas('quotation', function ($quo) use ($term) {
                        $quo->where('quotation_number', 'like', "%{$term}%")
                            ->orWhereHas('inquiry.customer', function ($c) use ($term) {
                                $c->where('name', 'like', "%{$term}%");
                            });
                    });
            });
        });

        if ($includeStage) {
            $stageGroups = BookingWorkflow::stageGroups();
            $stage = (string) request('stage', '');
            if (isset($stageGroups[$stage])) {
                $query->whereIn('status', $stageGroups[$stage]);
            }
        }
        if ($includeStatus) {
            $query->when(request('status'), fn ($q) => $q->where('status', request('status')));
        }
        $query->when(request('quotation_id'), fn ($q) => $q->where('quotation_id', request('quotation_id')));
        $query->when(request('quotation'), function ($q) {
            $term = trim((string) request('quotation'));
            if (mb_strlen($term) < 3) {
                return;
            }

            $q->whereHas('quotation', function ($quotationQ) use ($term) {
                $quotationQ
                    ->where('quotation_number', 'like', '%'.$term.'%')
                    ->orWhere('order_number', 'like', '%'.$term.'%')
                    ->orWhereHas('inquiry.customer', fn ($customerQ) => $customerQ->where('name', 'like', '%'.$term.'%'));
            });
        });
        $query->when(request('order_number'), function ($q) {
            $term = trim((string) request('order_number'));
            if (mb_strlen($term) < 3) {
                return;
            }

            $q->whereHas('quotation', fn ($quotationQ) => $quotationQ->where('order_number', 'like', '%'.$term.'%'));
        });
        $query->when(request('travel_from'), fn ($q) => $q->whereDate('travel_date', '>=', request('travel_from')));
        $query->when(request('travel_to'), fn ($q) => $q->whereDate('travel_date', '<=', request('travel_to')));
    }

    private function buildBookingIndexMetrics(array $statusCount): array
    {
        $groupSum = function (array $statuses) use ($statusCount): int {
            return array_sum(array_map(fn ($status) => (int) ($statusCount[$status] ?? 0), $statuses));
        };
        $stageGroups = BookingWorkflow::stageGroups();

        return [
            'total' => (int) array_sum($statusCount),
            'needs_confirmation' => $groupSum($stageGroups['needs_confirmation']),
            'ready_to_operate' => $groupSum($stageGroups['ready_to_operate']),
            'in_operation' => $groupSum($stageGroups['in_operation']),
            'reconciliation' => $groupSum($stageGroups['reconciliation']),
            'invoiced' => $groupSum($stageGroups['invoiced']),
            'completed' => $groupSum($stageGroups['completed']),
        ];
    }

    private function buildBookingIndexRows($bookings): array
    {
        $user = auth()->user();
        $firstItem = (int) ($bookings->firstItem() ?? 1);

        return $bookings->getCollection()->values()->map(function (Booking $booking, int $index) use ($user, $firstItem): array {
            $canEdit = (bool) ($user?->can('update', $booking) ?? false) && ! $booking->isFinal();
            $canDelete = (bool) ($user?->can('delete', $booking) ?? false) && ! $booking->isFinal();
            $canCancel = $canEdit && ! $booking->isCancelled();
            $displayStatus = BookingWorkflow::normalizeStatus((string) ($booking->status ?? ''));

            return [
                'booking' => $booking,
                'row_number' => $firstItem + $index,
                'booking_number' => (string) ($booking->booking_number ?? '-'),
                'order_number' => (string) ($booking->quotation?->order_number ?? '-'),
                'quotation_number' => (string) ($booking->quotation?->quotation_number ?? '-'),
                'service_total' => (int) ($booking->quotation?->items_count ?? 0),
                'voucher_total' => (int) ($booking->items_with_voucher_count ?? 0),
                'handled_by_name' => trim((string) ($booking->quotation?->inquiry?->handledBy?->name ?? '')) !== ''
                    ? (string) $booking->quotation->inquiry->handledBy->name
                    : '-',
                'status' => (string) ($booking->status ?? ''),
                'display_status' => $displayStatus,
                'stage' => BookingWorkflow::stageForStatus((string) ($booking->status ?? '')),
                'show_url' => route('bookings.show', $booking),
                'edit_url' => route('bookings.edit', $booking),
                'cancel_url' => route('bookings.cancel', $booking),
                'delete_url' => route('bookings.destroy', $booking),
                'can_edit' => $canEdit,
                'can_delete' => $canDelete,
                'can_cancel' => $canCancel,
            ];
        })->all();
    }

    private function buildBookingQuotationSuggestions($quotations): array
    {
        return $quotations->map(function (Quotation $quotation): array {
            return [
                'order_number' => trim((string) ($quotation->order_number ?? '')),
                'quotation_number' => trim((string) ($quotation->quotation_number ?? '')),
                'customer_name' => trim((string) ($quotation->inquiry?->customer?->name ?? '')) !== ''
                    ? (string) $quotation->inquiry->customer->name
                    : '-',
            ];
        })->all();
    }
}

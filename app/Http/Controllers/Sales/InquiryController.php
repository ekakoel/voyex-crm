<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Concerns\HandlesActivityTimelineAjax;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\User;
use App\Notifications\InquiryAssignedNotification;
use App\Services\ActivityAuditLogger;
use App\Services\InquiryHandlerClaimService;
use App\Support\InquiryDeadlineReminder;
use App\Support\InquiryWorkflowClassifier;
use App\Support\InquiryFirstResponseSla;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

class InquiryController extends Controller
{
    use HandlesActivityTimelineAjax;

    public function __construct(private readonly ActivityAuditLogger $activityAuditLogger) {}

    private const SOURCE_OPTIONS = [
        'phone',
        'email',
        'website',
        'walk-in',
        'whatsapp',
        'line',
        'wechat',
        'telegram',
        'instagram',
        'facebook',
        'tiktok',
        'linkedin',
        'traveloka',
        'klook',
        'referral',
        'other',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $searchKeyword = trim((string) request('q'));
        $selectedTab = (string) request('tab', 'new');
        if (! in_array($selectedTab, ['new', 'in_progress', 'archived'], true)) {
            $selectedTab = 'new';
        }

        $query = Inquiry::query()
            ->withTrashed()
            ->with([
                'customer',
                'creator',
                'handledBy:id,name',
                'assignedTo:id,name',
                'activeQuotation' => function ($quotationQuery) {
                    $quotationQuery
                        ->select([
                            'quotations.id',
                            'quotations.inquiry_id',
                            'quotations.quotation_number',
                            'quotations.order_number',
                            'quotations.status',
                            'quotations.updated_at',
                            'quotations.deleted_at',
                        ])
                        ->withCount('items');
                },
                'itineraries' => function ($itineraryQuery) {
                    $itineraryQuery
                        ->select([
                            'itineraries.id',
                            'itineraries.title',
                            'itineraries.status',
                            'itineraries.is_active',
                            'itineraries.updated_at',
                        ])
                        ->orderByDesc('itineraries.is_active')
                        ->orderByDesc('itineraries.updated_at');
                },
            ])
            ->withCount('itineraries');

        if ($searchKeyword !== '') {
            if (mb_strlen($searchKeyword) < 3) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($sub) use ($searchKeyword) {
                    $sub
                        ->where('inquiry_number', 'like', "%{$searchKeyword}%")
                        ->orWhere('status', 'like', "%{$searchKeyword}%")
                        ->orWhere('priority', 'like', "%{$searchKeyword}%")
                        ->orWhereRaw("DATE_FORMAT(deadline, '%Y-%m-%d') LIKE ?", ["%{$searchKeyword}%"])
                        ->orWhereHas('customer', function ($c) use ($searchKeyword) {
                            $c->where('name', 'like', "%{$searchKeyword}%");
                        })
                        ->orWhereHas('creator', function ($creatorQuery) use ($searchKeyword) {
                            $creatorQuery->where('name', 'like', "%{$searchKeyword}%");
                        })
                        ->orWhereHas('itineraries', function ($itineraryQuery) use ($searchKeyword) {
                            $itineraryQuery
                                ->where('title', 'like', "%{$searchKeyword}%")
                                ->orWhere('status', 'like', "%{$searchKeyword}%");
                        });
                });
            }
        }

        $query->when(request('priority'), fn ($q) => $q->where('priority', request('priority')));

        $baseFilteredQuery = clone $query;

        // Build stats cards for KPI
        $statsCards = $this->buildInquiryStatsCards(clone $baseFilteredQuery);

        $this->applyInquiryTabFilter($query, $selectedTab);

        $perPage = (int) request('per_page', 10);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 10;

        $inquiries = $query
            ->orderByDesc('created_at')
            ->orderByRaw('deadline IS NULL, deadline ASC')
            ->paginate($perPage)
            ->withQueryString();

        $tabCounts = [
            'new' => $this->countInquiryTab(clone $baseFilteredQuery, 'new'),
            'in_progress' => $this->countInquiryTab(clone $baseFilteredQuery, 'in_progress'),
            'archived' => $this->countInquiryTab(clone $baseFilteredQuery, 'archived'),
        ];

        $inquiryTabs = $this->buildInquiryTabs(
            $tabCounts,
            $selectedTab,
            request()->except('tab', 'page')
        );
        $inquiryRows = $this->buildInquiryIndexRows($inquiries);
        $perPageOptions = [10, 25, 50, 100];

        return view('modules.inquiries.index', compact(
            'inquiries',
            'selectedTab',
            'tabCounts',
            'inquiryTabs',
            'inquiryRows',
            'perPageOptions',
            'statsCards'
        ));
    }

    private function buildInquiryStatsCards(Builder $query): array
    {
        $total = (clone $query)->count();
        $newCount = $this->countInquiryTab(clone $query, 'new');
        $inProgressCount = $this->countInquiryTab(clone $query, 'in_progress');
        $archivedCount = $this->countInquiryTab(clone $query, 'archived');

        return [
            [
                'label' => ui_phrase('Inquiries'),
                'value' => (string) $total,
                'tone' => ui_phrase('indigo'),
            ],
            [
                'label' => ui_phrase('New'),
                'value' => (string) $newCount,
                'tone' => ui_phrase('violet'),
            ],
            [
                'label' => ui_phrase('In Progress'),
                'value' => (string) $inProgressCount,
                'tone' => ui_phrase('tael'),
            ],
            [
                'label' => ui_phrase('Archived'),
                'value' => (string) $archivedCount,
                'tone' => ui_phrase('emerald'),
            ],
        ];
    }

    private function buildInquiryTabs(array $tabCounts, string $selectedTab, array $queryBase): array
    {
        return [
            [
                'key' => 'new',
                'label' => ui_phrase('New'),
                'count' => (int) ($tabCounts['new'] ?? 0),
                'is_active' => $selectedTab === 'new',
                'url' => route('inquiries.index', array_merge($queryBase, ['tab' => 'new'])),
            ],
            [
                'key' => 'in_progress',
                'label' => ui_phrase('In Progress'),
                'count' => (int) ($tabCounts['in_progress'] ?? 0),
                'is_active' => $selectedTab === 'in_progress',
                'url' => route('inquiries.index', array_merge($queryBase, ['tab' => 'in_progress'])),
            ],
            [
                'key' => 'archived',
                'label' => ui_phrase('Archived'),
                'count' => (int) ($tabCounts['archived'] ?? 0),
                'is_active' => $selectedTab === 'archived',
                'url' => route('inquiries.index', array_merge($queryBase, ['tab' => 'archived'])),
            ],
        ];
    }

    private function buildInquiryIndexRows(\Illuminate\Pagination\LengthAwarePaginator $inquiries): array
    {
        $currentUserId = (int) (auth()->id() ?? 0);
        /** @var \App\Models\User|null $user */
        $user = auth()->user();
        $canAccessQuotationModule = $user?->can('module.quotations.access') ?? false;
        $canCreateQuotation = $user?->can('module.quotations.create') ?? false;
        $canHandleInquiries = ($user?->hasAnyRole(['Reservation', 'Manager', 'Director']) ?? false)
            && ($user?->can('module.inquiries.update') ?? false);
        $firstItem = (int) ($inquiries->firstItem() ?? 1);

        return $inquiries->getCollection()->values()->map(function (Inquiry $inquiry, int $index) use (
            $currentUserId,
            $user,
            $canAccessQuotationModule,
            $canCreateQuotation,
            $canHandleInquiries,
            $firstItem
        ): array {
            $handlerIdForActions = (int) ($inquiry->handled_by ?? 0);
            if ($handlerIdForActions <= 0) {
                $handlerIdForActions = (int) ($inquiry->assigned_to ?? 0);
            }
            $linkedQuotation = $inquiry->activeQuotation;
            $hasLinkedQuotation = $linkedQuotation !== null;
            $canProcessInquiry = $canHandleInquiries
                && ! $inquiry->isFinal()
                && $handlerIdForActions > 0
                && $handlerIdForActions === $currentUserId;
            $canClaimOrProcessInquiry = $canHandleInquiries
                && ! $inquiry->isFinal()
                && ($handlerIdForActions <= 0 || $handlerIdForActions === $currentUserId);

            $quotationNumber = trim((string) ($linkedQuotation?->quotation_number ?? ''));
            $orderNumber = trim((string) ($linkedQuotation?->order_number ?? ''));
            $quotationSummary = $hasLinkedQuotation
                ? ($quotationNumber !== '' ? $quotationNumber : '-').' | '.($orderNumber !== '' ? $orderNumber : '-')
                : '-';

            $canOpenLinkedQuotation = $hasLinkedQuotation
                && Route::has('quotations.show')
                && $canAccessQuotationModule;
            $workflow = InquiryWorkflowClassifier::classify(
                (string) ($inquiry->status ?? 'new_request'),
                $hasLinkedQuotation,
                $handlerIdForActions <= 0,
                $inquiry->deadline,
                now()
            );
            $nextAction = InquiryWorkflowClassifier::nextAction(
                (string) ($inquiry->status ?? 'new_request'),
                $linkedQuotation?->status,
                $hasLinkedQuotation,
                $workflow['is_unattended'],
                $canClaimOrProcessInquiry
            );
            $nextActionUrl = $canOpenLinkedQuotation
                ? route('quotations.show', $linkedQuotation)
                : route('inquiries.show', $inquiry);

            return [
                'inquiry' => $inquiry,
                'row_number' => $firstItem + $index,
                'customer_name' => trim((string) ($inquiry->customer?->name ?? '')) !== ''
                    ? (string) $inquiry->customer->name
                    : '-',
                'status' => (string) ($inquiry->status ?? 'new_request'),
                'workflow_category' => $workflow['category'],
                'workflow_unattended' => $workflow['is_unattended'],
                'workflow_overdue' => $workflow['is_overdue'],
                'next_action' => $nextAction,
                'next_action_url' => $nextActionUrl,
                'priority' => (string) ($inquiry->priority ?? ''),
                'creator_name' => trim((string) ($inquiry->creator?->name ?? '')) !== ''
                    ? (string) $inquiry->creator->name
                    : '-',
                'assigned_to_name' => trim((string) ($inquiry->handledBy?->name ?? $inquiry->assignedTo?->name ?? '')) !== ''
                    ? (string) ($inquiry->handledBy?->name ?? $inquiry->assignedTo?->name)
                    : '-',
                'deadline_display' => $inquiry->deadline ? $inquiry->deadline->format('Y-m-d') : '-',
                'has_linked_quotation' => $hasLinkedQuotation,
                'quotation_summary' => $quotationSummary,
                'quotation_status' => (string) ($linkedQuotation?->status ?? 'draft'),
                'can_open_linked_quotation' => $canOpenLinkedQuotation,
                'quotation_show_url' => $canOpenLinkedQuotation ? route('quotations.show', $linkedQuotation) : null,
                'show_url' => route('inquiries.show', $inquiry),
                'edit_url' => route('inquiries.edit', $inquiry),
                'can_edit' => (bool) ($user?->can('update', $inquiry) ?? false)
                    && ! $hasLinkedQuotation
                    && ! $inquiry->isFinal(),
                'can_process' => $canProcessInquiry,
                'can_generate_quotation' => ! $hasLinkedQuotation && $canProcessInquiry && $canCreateQuotation,
                'create_itinerary_url' => route('itineraries.create', ['inquiry_id' => $inquiry->id]),
                'create_quotation_url' => route('quotations.create', ['inquiry_id' => $inquiry->id]),
            ];
        })->all();
    }

    private function countInquiryTab(Builder $query, string $tab): int
    {
        $this->applyInquiryTabFilter($query, $tab);

        return (int) $query->count();
    }

    private function applyInquiryTabFilter(Builder $query, string $tab): void
    {
        // CRM Standard: Archived = Closed deals (won/lost/expired)
        $archivedStatuses = ['converted_to_booking', 'lost', 'cancelled', 'expired', 'unqualified'];

        // CRM Standard: In Progress = Already handled by sales, active pipeline
        $inProgressStatuses = [
            'assigned', 'contacted', 'waiting_customer', 'qualified',
            'itinerary_in_progress', 'quotation_in_progress', 'quotation_sent',
            'under_negotiation', 'accepted',
        ];

        // CRM Standard: New = Raw leads, no sales activity yet
        $newStatuses = ['new_request', 'need_customer_data', 'registered'];

        if ($tab === 'archived') {
            $query->whereIn('status', $archivedStatuses);

            return;
        }

        if ($tab === 'in_progress') {
            $query->whereNull('deleted_at')
                ->where(function (Builder $subQuery) use ($inProgressStatuses): void {
                $subQuery
                    ->whereIn('status', $inProgressStatuses)
                    ->orWhereHas('itineraries')
                    ->orWhereHas('activeQuotation')
                    ->orWhereHas('itineraries.quotation');
            });
            $query->whereNotIn('status', ['expired', 'cancelled', 'lost', 'unqualified', 'converted_to_booking']);

            return;
        }

        // New tab: only raw leads without any sales activity
        $query->whereNull('deleted_at')
            ->whereIn('status', $newStatuses)
            ->whereDoesntHave('itineraries')
            ->whereDoesntHave('activeQuotation')
            ->whereDoesntHave('itineraries.quotation');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('modules.inquiries.create', $this->buildInquiryFormViewData());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validateInquiryPayload($request);
        $validated = $this->normalizeInquiryAssignmentPayload($validated);
        $validated['status'] = 'new_request';

        $inquiry = Inquiry::withoutActivityLogging(function () use ($validated) {
            return Inquiry::query()->create($validated);
        });
        $this->activityAuditLogger->logCreated($inquiry, $this->buildInquiryAuditSnapshot($inquiry), 'Inquiry');

        $handlerId = (int) ($inquiry->handled_by ?? $inquiry->assigned_to ?? 0);
        if ($handlerId > 0) {
            $this->notifyInquiryAssignee($inquiry, $handlerId, 'assigned');
        }

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', ui_phrase('Inquiry created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Inquiry $inquiry)
    {
        $inquiry->load(['customer', 'creator', 'handledBy:id,name', 'assignedTo:id,name', 'activeQuotation:id,inquiry_id,status,deleted_at']);
        $itineraries = $inquiry->itineraries()
            ->with('destination:id,name')
            ->with(['dayPoints:id,itinerary_id,day_number,break_start_time,break_end_time'])
            ->orderByDesc('itineraries.updated_at')
            ->get([
                'itineraries.id',
                'itineraries.title',
                'itineraries.destination_id',
                'itineraries.duration_days',
            ]);
        $quotations = Quotation::query()
            ->withTrashed()
            ->where('inquiry_id', $inquiry->id)
            ->with('itinerary:id,title')
            ->latest('quotations.updated_at')
            ->get([
                'quotations.id',
                'quotations.quotation_number',
                'quotations.order_number',
                'quotations.status',
                'quotations.inquiry_id',
                'quotations.itinerary_id',
                'quotations.updated_at',
                'quotations.deleted_at',
            ]);
        $communications = $inquiry->communications()
            ->with('creator:id,name')
            ->latest('contact_at')
            ->latest('id')
            ->get();
        $firstResponse = $communications->whereNotNull('contact_at')->sortBy('contact_at')->first();
        $firstResponseAt = $firstResponse?->contact_at;
        $firstResponseSla = InquiryFirstResponseSla::assess(
            $inquiry->created_at ?? now(),
            $firstResponseAt,
            now()
        );
        $firstResponseDueAt = $firstResponseSla['due_at'];
        $firstResponseStatus = $firstResponseSla['status'];
        $communicationChannels = self::SOURCE_OPTIONS;

        $activities = $inquiry->activities()
            ->with('user:id,name')
            ->latest()
            ->paginate(5, ['*'], 'activity_page')
            ->withQueryString();
        if ($this->wantsActivityTimelineFragment($request)) {
            return $this->activityTimelineFragmentResponse($activities);
        }

        return view('modules.inquiries.show', compact('inquiry', 'itineraries', 'quotations', 'activities', 'communications', 'firstResponseAt', 'firstResponseDueAt', 'firstResponseStatus', 'communicationChannels'));
    }

    public function claim(Request $request, Inquiry $inquiry, InquiryHandlerClaimService $claimService): RedirectResponse
    {
        abort_unless($request->user()?->can('claim', $inquiry), 403);

        $claimedInquiry = $claimService->claim((int) $inquiry->id, $request->user());

        return redirect()
            ->route('inquiries.show', $claimedInquiry)
            ->with('success', ui_phrase('Inquiry has been assigned to you.'));
    }

    public function setDeadline(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $this->authorize('setDeadline', $inquiry);

        $validated = $request->validate([
            'deadline' => ['nullable', 'date'],
        ]);

        $beforeAudit = $this->buildInquiryAuditSnapshot($inquiry);
        $inquiry->update([
            'deadline' => $validated['deadline'] ?? null,
        ]);
        $inquiry->refresh();
        $this->activityAuditLogger->logUpdated(
            $inquiry,
            $beforeAudit,
            $this->buildInquiryAuditSnapshot($inquiry),
            'Inquiry'
        );

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', ui_phrase('Quotation deadline updated successfully.'));
    }

    public function storeCommunication(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && (
            $user->can('claim', $inquiry)
            || $user->can('update', $inquiry)
            || $user->can('reassign', $inquiry)
        ), 403);
        abort_if($inquiry->isFinal(), 403);

        $validated = $request->validate([
            'channel' => ['required', Rule::in(self::SOURCE_OPTIONS)],
            'summary' => ['required', 'string', 'max:2000'],
            'contact_at' => [
                'nullable',
                'date',
                'before_or_equal:now',
                function (string $attribute, mixed $value, \Closure $fail) use ($inquiry): void {
                    if ($value && $inquiry->created_at && \Illuminate\Support\Carbon::parse($value)->lt($inquiry->created_at)) {
                        $fail(ui_phrase('Contact time cannot be before inquiry creation.'));
                    }
                },
            ],
        ]);

        $inquiry->communications()->create([
            'created_by' => $user->id,
            'channel' => $validated['channel'],
            'summary' => trim($validated['summary']),
            'contact_at' => $validated['contact_at'] ?? now(),
        ]);

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', ui_phrase('Customer communication recorded successfully.'));
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        if (! $user || ! $user->can('module.inquiries.access')) {
            return response()->json([
                'enabled' => false,
                'count' => 0,
                'items' => [],
            ], $user ? 200 : 401);
        }

        $query = InquiryDeadlineReminder::attentionQueryForUser($user);
        $attentionIds = (clone $query)->pluck('inquiries.id')->map(fn ($id): int => (int) $id);
        $deadlineIds = InquiryDeadlineReminder::queryForUser($user)->pluck('inquiries.id')->map(fn ($id) => (int) $id)->all();

        $items = (clone $query)
            ->with('customer:id,name,company_name')
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'customer_id', 'inquiry_number', 'status', 'priority', 'deadline'])
            ->map(function (Inquiry $inquiry) use ($deadlineIds): array {
                $isDeadline = in_array((int) $inquiry->id, $deadlineIds, true);

                return [
                    'id' => (int) $inquiry->id,
                    'inquiry_number' => (string) ($inquiry->inquiry_number ?? ''),
                    'customer_name' => (string) ($inquiry->customer?->name ?? $inquiry->customer?->company_name ?? '-'),
                    'status' => (string) ($inquiry->status ?? ''),
                    'status_label' => ui_phrase(ucwords(str_replace('_', ' ', (string) $inquiry->status))),
                    'priority' => (string) ($inquiry->priority ?? 'normal'),
                    'deadline' => optional($inquiry->deadline)->toDateString(),
                    'deadline_label' => $isDeadline ? InquiryDeadlineReminder::reminderLabel($inquiry->deadline) : null,
                    'type' => $isDeadline ? 'deadline' : 'unprocessed',
                    'title' => $isDeadline
                        ? ui_phrase($inquiry->deadline && $inquiry->deadline->toDateString() < today()->toDateString() ? 'Quotation deadline overdue' : 'Quotation deadline approaching')
                        : ui_phrase('Needs processing'),
                    'url' => route('inquiries.show', $inquiry),
                ];
            })
            ->keyBy('id');

        $assignmentNotifications = \Illuminate\Notifications\DatabaseNotification::query()
            ->where('notifiable_id', (int) $user->id)
            ->where('notifiable_type', get_class($user))
            ->where('type', InquiryAssignedNotification::class)
            ->whereNull('read_at')
            ->latest('created_at')
            ->get();

        $assignmentInquiryIds = [];
        foreach ($assignmentNotifications as $notification) {
            $data = $notification->data ?? [];
            $inquiryId = (int) ($data['inquiry_id'] ?? 0);
            if ($inquiryId < 1 || isset($assignmentInquiryIds[$inquiryId])) {
                continue;
            }
            $assignmentInquiryIds[$inquiryId] = true;

            $items->put($inquiryId, [
                'id' => $inquiryId,
                'notification_id' => (string) $notification->id,
                'inquiry_number' => (string) ($data['inquiry_number'] ?? ''),
                'customer_name' => (string) ($data['customer_name'] ?? ''),
                'status' => (string) ($data['status'] ?? ''),
                'status_label' => ui_phrase(ucwords(str_replace('_', ' ', (string) ($data['status'] ?? '')))),
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'deadline' => $data['deadline'] ?? null,
                'deadline_label' => null,
                'type' => 'assignment',
                'title' => (string) ($data['title'] ?? ui_phrase('Inquiry assigned to you')),
                'url' => (string) ($data['url'] ?? route('inquiries.show', $inquiryId)),
                'created_at' => $notification->created_at?->toIso8601String(),
            ]);
        }

        $items = $items->sortByDesc(fn (array $item) => $item['created_at'] ?? $item['deadline'] ?? '')
            ->values();

        return response()->json([
            'enabled' => true,
            'count' => $attentionIds->merge($assignmentNotifications->map(fn ($notification): int => (int) (($notification->data ?? [])['inquiry_id'] ?? 0)))
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->count(),
            'items' => $items->take(8)->values(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Inquiry $inquiry)
    {
        $inquiry->loadMissing(['activeQuotation:id,inquiry_id,status,deleted_at']);
        if (! $this->canManageInquiry($inquiry, 'update') && ! $request->user()?->can('reassign', $inquiry)) {
            return $this->denyInquiryMutation($inquiry);
        }
        if ($inquiry->isFinal()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', ui_phrase('Inquiry is final and cannot be edited.'));
        }
        if ($this->isInquiryLockedByQuotation($inquiry)) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', ui_phrase('Inquiry is locked by quotation and cannot be edited.'));
        }
        $assignmentLocked = $inquiry->hasLinkedDownstreamDocuments();
        $canChangeAssignedTo = (bool) $request->user()?->can('reassign', $inquiry);
        $activities = $inquiry->activities()
            ->with('user:id,name')
            ->latest()
            ->paginate(5, ['*'], 'activity_page')
            ->withQueryString();

        if ($this->wantsActivityTimelineFragment($request)) {
            return $this->activityTimelineFragmentResponse($activities);
        }

        return view('modules.inquiries.edit', array_merge(
            $this->buildInquiryFormViewData(),
            compact('inquiry', 'activities', 'assignmentLocked', 'canChangeAssignedTo')
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Inquiry $inquiry)
    {
        $inquiry->loadMissing(['activeQuotation:id,inquiry_id,status,deleted_at']);
        $canUpdate = $this->canManageInquiry($inquiry, 'update');
        $canReassign = (bool) $request->user()?->can('reassign', $inquiry);
        if (! $canUpdate && ! $canReassign) {
            return $this->denyInquiryMutation($inquiry);
        }
        if ($inquiry->isFinal()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', ui_phrase('Inquiry is final and cannot be edited.'));
        }
        if ($this->isInquiryLockedByQuotation($inquiry)) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', ui_phrase('Inquiry is locked by quotation and cannot be updated.'));
        }
        $validated = $this->validateInquiryPayload($request);
        $existingHandlerId = (int) ($inquiry->handled_by ?? $inquiry->assigned_to ?? 0);
        $assignmentLocked = $inquiry->hasLinkedDownstreamDocuments();
        $validated = $this->normalizeInquiryAssignmentPayload(
            $validated,
            $assignmentLocked ? $existingHandlerId : null,
            $assignmentLocked
        );
        $newHandlerId = (int) ($validated['assigned_to'] ?? $validated['handled_by'] ?? 0);

        if (! $canUpdate && $this->inquiryDetailsChanged($inquiry, $validated)) {
            abort(403);
        }

        if ($newHandlerId !== $existingHandlerId && ! $canReassign) {
            abort(403);
        }

        $beforeAudit = $this->buildInquiryAuditSnapshot($inquiry);
        Inquiry::withoutActivityLogging(function () use ($inquiry, $validated): void {
            $inquiry->update($validated);
        });
        $inquiry->refresh();
        $this->activityAuditLogger->logUpdated($inquiry, $beforeAudit, $this->buildInquiryAuditSnapshot($inquiry), 'Inquiry');

        if ($newHandlerId > 0 && $newHandlerId !== $existingHandlerId) {
            $action = $existingHandlerId > 0 ? 'reassigned' : 'assigned';
            $this->notifyInquiryAssignee($inquiry, $newHandlerId, $action);
        }

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', ui_phrase('Inquiry updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Inquiry $inquiry)
    {
        abort_unless(auth()->user()?->can('delete', $inquiry), 403);
        if ($inquiry->isFinal()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', ui_phrase('Inquiry is final and cannot be edited.'));
        }
        $inquiry->delete();

        return redirect()
            ->route('inquiries.index')
            ->with('success', ui_phrase('Inquiry deactivated successfully.'));
    }

    public function toggleStatus(string|int $inquiry)
    {
        $inquiry = Inquiry::withTrashed()->findOrFail($inquiry);
        $user = auth()->user();
        abort_unless($user?->can($inquiry->trashed() ? 'restore' : 'delete', $inquiry), 403);
        if ($inquiry->isFinal()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', ui_phrase('Inquiry is final and status cannot be changed.'));
        }

        if ($inquiry->trashed()) {
            $inquiry->restore();

            return redirect()
                ->route('inquiries.index')
                ->with('success', ui_phrase('Inquiry activated successfully.'));
        }

        $inquiry->delete();

        return redirect()
            ->route('inquiries.index')
            ->with('success', ui_phrase('Inquiry deactivated successfully.'));
    }

    private function canManageInquiry(Inquiry $inquiry, string $ability = 'update'): bool
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if (! in_array($ability, ['update', 'delete'], true)) {
            $ability = 'update';
        }

        return $user->can($ability, $inquiry);
    }

    private function notifyInquiryAssignee(Inquiry $inquiry, int $handlerId, string $action): void
    {
        $handler = User::query()->find($handlerId);
        if ($handler && filled($handler->email)) {
            $handler->notify(new InquiryAssignedNotification($inquiry, $action));
        }
    }

    private function inquiryDetailsChanged(Inquiry $inquiry, array $validated): bool
    {
        return (int) ($validated['customer_id'] ?? 0) !== (int) $inquiry->customer_id
            || (string) ($validated['source'] ?? '') !== (string) ($inquiry->source ?? '')
            || (string) ($validated['priority'] ?? '') !== (string) ($inquiry->priority ?? '')
            || ($validated['deadline'] ?? null) !== $inquiry->deadline?->toDateString()
            || (string) ($validated['notes'] ?? '') !== (string) ($inquiry->notes ?? '');
    }

    private function isInquiryLockedByQuotation(Inquiry $inquiry): bool
    {
        $inquiry->loadMissing('activeQuotation:id,inquiry_id,status,deleted_at');

        return $inquiry->hasLinkedQuotation();
    }

    private function denyInquiryMutation(Inquiry $inquiry)
    {
        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('error', ui_phrase('You do not have permission to modify this inquiry.'));
    }

    private function buildInquiryAuditSnapshot(Inquiry $inquiry): array
    {
        return [
            'inquiry_number' => (string) ($inquiry->inquiry_number ?? ''),
            'customer_id' => (int) ($inquiry->customer_id ?? 0),
            'source' => (string) ($inquiry->source ?? ''),
            'status' => (string) ($inquiry->status ?? ''),
            'priority' => (string) ($inquiry->priority ?? ''),
            'assigned_to' => (int) ($inquiry->assigned_to ?? 0),
            'handled_by' => (int) ($inquiry->handled_by ?? 0),
            'deadline' => optional($inquiry->deadline)->format('Y-m-d'),
            'reminder_enabled' => (bool) ($inquiry->reminder_enabled ?? false),
            'notes' => trim((string) ($inquiry->notes ?? '')),
        ];
    }

    private function buildInquiryFormViewData(): array
    {
        return [
            'customers' => Customer::query()
                ->select(['id', 'name', 'code'])
                ->orderBy('name')
                ->get(),
            'handlerUsers' => $this->handlerUsersQuery()->get(['id', 'name']),
            'sourceOptions' => self::SOURCE_OPTIONS,
            'canSetDeadline' => (bool) auth()->user()?->can('inquiries.set-deadline'),
        ];
    }

    private function validateInquiryPayload(Request $request): array
    {
        $rules = [
            'customer_id' => ['required', 'exists:customers,id'],
            'source' => ['nullable', Rule::in(self::SOURCE_OPTIONS)],
            'priority' => ['required', Rule::in(['low', 'normal', 'high'])],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'notes' => ['nullable', 'string'],
        ];

        if ($request->user()?->can('inquiries.set-deadline')) {
            $rules['deadline'] = ['nullable', 'date'];
        }

        return $request->validate($rules);
    }

    private function normalizeInquiryAssignmentPayload(
        array $validated,
        ?int $lockedHandlerId = null,
        bool $assignmentLocked = false
    ): array
    {
        if ($assignmentLocked) {
            $validated['assigned_to'] = $lockedHandlerId ?: null;
        } else {
            $this->assertAssignedToRole($validated['assigned_to'] ?? null);
        }

        $validated['reminder_enabled'] = true;
        $validated['handled_by'] = $validated['assigned_to'] ?? null;

        return $validated;
    }

    private function handlerUsersQuery(): Builder
    {
        return User::query()
            ->whereHas('roles', function (Builder $query): void {
                $query->whereIn('name', ['Reservation', 'Manager', 'Director']);
            })
            ->orderBy('name');
    }

    private function assertAssignedToRole(?int $assignedToId): void
    {
        $id = (int) ($assignedToId ?? 0);
        if ($id <= 0) {
            return;
        }

        $isValidHandler = $this->handlerUsersQuery()
            ->where('id', $id)
            ->exists();

        if (! $isValidHandler) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'assigned_to' => ui_phrase('Assigned To must be Reservation, Manager, or Director.'),
            ]);
        }
    }
}

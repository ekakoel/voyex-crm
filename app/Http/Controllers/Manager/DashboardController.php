<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\InquiryFollowUp;
use App\Models\Itinerary;
use App\Models\Quotation;
use App\Models\User;
use App\Services\ModuleService;
use App\Support\Workflow\QuotationStatusNormalizer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $now = Carbon::now();
        $canInquiries = (bool) $user?->can('module.inquiries.access');
        $canQuotations = (bool) $user?->can('module.quotations.access');
        $canItineraries = (bool) $user?->can('module.itineraries.access');
        $bookingsModuleEnabled = ModuleService::isEnabledStatic('bookings');
        $canBookings = $bookingsModuleEnabled && (bool) $user?->can('module.bookings.access');

        // Manager dashboard scope: Manager + Marketing team data.
        $teamIds = User::role(['Manager', 'Marketing'])->pluck('id')->toArray();
        if ($user?->id && ! in_array($user->id, $teamIds, true)) {
            $teamIds[] = $user->id;
        }
        if (empty($teamIds) && $user?->id) {
            $teamIds = [$user->id];
        }

        $currentMonthStart = $now->copy()->startOfMonth();
        $currentMonthEnd = $now->copy()->endOfDay();

        $teamInquiryQuery = Inquiry::query()->whereIn('created_by', $teamIds);
        $teamQuotationQuery = Quotation::query()->whereHas('inquiry', fn (Builder $q) => $q->whereIn('created_by', $teamIds));
        $teamBookingQuery = Booking::query()
            ->join('quotations', 'bookings.quotation_id', '=', 'quotations.id')
            ->join('inquiries', 'quotations.inquiry_id', '=', 'inquiries.id')
            ->whereIn('inquiries.created_by', $teamIds);

        $excludeCreatorScope = function (Builder $query) use ($user): void {
            if (! Schema::hasColumn('quotations', 'created_by')) {
                return;
            }

            $query->where(function (Builder $inner) use ($user): void {
                $inner->whereNull('created_by')
                    ->orWhere('created_by', '!=', (int) ($user?->id ?? 0));
            });
        };

        $totalInquiries = $canInquiries ? (clone $teamInquiryQuery)->count() : 0;
        $inquiriesThisMonth = $canInquiries
            ? (clone $teamInquiryQuery)->whereBetween('created_at', [$currentMonthStart, $currentMonthEnd])->count()
            : 0;

        $totalQuotations = $canQuotations ? (clone $teamQuotationQuery)->count() : 0;
        $quotationsThisMonth = $canQuotations
            ? (clone $teamQuotationQuery)->whereBetween('created_at', [$currentMonthStart, $currentMonthEnd])->count()
            : 0;

        $totalItineraries = $canItineraries
            ? Itinerary::query()->whereHas('inquiry', fn (Builder $q) => $q->whereIn('created_by', $teamIds))->count()
            : 0;

        $totalBookings = $canBookings ? (clone $teamBookingQuery)->count('bookings.id') : 0;
        $bookingsThisMonth = $canBookings
            ? (clone $teamBookingQuery)->whereBetween('bookings.created_at', [$currentMonthStart, $currentMonthEnd])->count('bookings.id')
            : 0;

        $kpis = [];
        $kpis['monthly_revenue'] = $canBookings
            ? (clone $teamBookingQuery)
                ->whereBetween('bookings.created_at', [$currentMonthStart, $currentMonthEnd])
                ->sum('quotations.final_amount')
            : 0;

        $kpis['conversion_rate'] = ($canBookings && $canInquiries && $totalInquiries > 0)
            ? round(($totalBookings / $totalInquiries) * 100, 1)
            : 0;

        $unattendedInquiryCount = $canInquiries
            ? (clone $teamInquiryQuery)
                ->whereNotIn('status', Inquiry::TERMINAL_STATUSES)
                ->where(function (Builder $query): void {
                    $query->whereNull('handled_by')->orWhere('handled_by', 0);
                })
                ->where(function (Builder $query): void {
                    $query->whereNull('assigned_to')->orWhere('assigned_to', 0);
                })
                ->count()
            : 0;

        $overdueInquiryCount = $canInquiries
            ? (clone $teamInquiryQuery)
                ->whereNotIn('status', Inquiry::TERMINAL_STATUSES)
                ->whereNotNull('deadline')
                ->whereDate('deadline', '<', $now->toDateString())
                ->whereDoesntHave('quotation')
                ->whereDoesntHave('itineraries.quotations')
                ->count()
            : 0;

        $quotationsPendingCount = $canQuotations
            ? (clone $teamQuotationQuery)->whereIn('status', [Quotation::STATUS_NEED_VALIDATION, Quotation::STATUS_PENDING_VALIDATION])->count()
            : 0;

        $followUpsDueTodayCount = $canInquiries
            ? InquiryFollowUp::query()
                ->where('is_done', false)
                ->whereDate('due_date', $now->toDateString())
                ->whereHas('inquiry', fn (Builder $query) => $query->whereIn('created_by', $teamIds))
                ->count()
            : 0;

        $kpis['overdue_followups'] = $canInquiries
            ? InquiryFollowUp::query()
                ->where('is_done', false)
                ->whereDate('due_date', '<', $now->toDateString())
                ->whereHas('inquiry', fn (Builder $q) => $q->whereIn('created_by', $teamIds))
                ->count()
            : 0;

        $teamPendingQuotations = $canQuotations
            ? (clone $teamQuotationQuery)->whereIn('status', [Quotation::STATUS_NEED_VALIDATION, Quotation::STATUS_PENDING_VALIDATION])
            : Quotation::query()->whereRaw('1 = 0');

        $nonCreatorApprovalCountSql = Schema::hasColumn('quotations', 'created_by')
            ? '(SELECT COUNT(*) FROM quotation_approvals qa'
                .' WHERE qa.quotation_id = quotations.id'
                .' AND (quotations.created_by IS NULL OR qa.user_id <> quotations.created_by))'
            : '(SELECT COUNT(*) FROM quotation_approvals qa WHERE qa.quotation_id = quotations.id)';

        $needsReservationApprovalCount = $canQuotations
            ? (clone $teamPendingQuotations)
                ->whereRaw("{$nonCreatorApprovalCountSql} = 0")
                ->count()
            : 0;

        $needsManagerApprovalCount = $canQuotations
            ? (clone $teamPendingQuotations)
                ->where($excludeCreatorScope)
                ->whereDoesntHave('approvals', fn (Builder $q) => $q->where('user_id', (int) ($user?->id ?? 0)))
                ->whereRaw("{$nonCreatorApprovalCountSql} < 2")
                ->count()
            : 0;

        $needsDirectorApprovalCount = $canQuotations
            ? (clone $teamPendingQuotations)
                ->whereRaw("{$nonCreatorApprovalCountSql} = 1")
                ->count()
            : 0;

        $statsCards = [];

        if ($canBookings) {
            $statsCards[] = [
                'key' => 'revenue',
                'label' => ui_phrase('Team Revenue (MTD)'),
                'value' => (int) round($kpis['monthly_revenue']),
                'caption' => ui_phrase(':date bookings', ['date' => $now->format('Y-m-d')]),
                'tone' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
            ];
        }

        if ($canInquiries) {
            $statsCards[] = [
                'key' => 'inquiries',
                'label' => ui_phrase('Team :term', ['term' => ui_phrase('inquiries')]),
                'value' => $totalInquiries,
                'caption' => ui_phrase(':count this month', ['count' => number_format($inquiriesThisMonth)]),
                'tone' => 'bg-slate-50 text-slate-700 border-slate-100',
            ];
        }

        if ($canQuotations) {
            $statsCards[] = [
                'key' => 'quotations',
                'label' => ui_phrase('Team :term', ['term' => ui_phrase('quotations')]),
                'value' => $totalQuotations,
                'caption' => ui_phrase(':count this month', ['count' => number_format($quotationsThisMonth)]),
                'tone' => 'bg-sky-50 text-sky-700 border-sky-100',
            ];
        }

        if ($canBookings) {
            $statsCards[] = [
                'key' => 'bookings',
                'label' => ui_phrase('Team :term', ['term' => ui_phrase('bookings')]),
                'value' => $totalBookings,
                'caption' => ui_phrase(':count this month', ['count' => number_format($bookingsThisMonth)]),
                'tone' => 'bg-indigo-50 text-indigo-700 border-indigo-100',
            ];
        }

        if ($canQuotations) {
            $statsCards[] = [
                'key' => 'manager_action_queue',
                'label' => ui_phrase('Manager Action Queue'),
                'value' => $needsManagerApprovalCount,
                'caption' => ui_phrase('Need your approval'),
                'tone' => 'bg-amber-50 text-amber-700 border-amber-100',
            ];
        }

        if ($canInquiries) {
            $statsCards[] = [
                'key' => 'overdue',
                'label' => ui_phrase('Overdue Follow-ups'),
                'value' => $kpis['overdue_followups'],
                'caption' => ui_phrase('Past due follow-ups'),
                'tone' => 'bg-rose-50 text-rose-700 border-rose-100',
            ];
        }

        // Standard dashboard KPI grid: max 6 cards.
        $statsCards = array_values(array_slice($statsCards, 0, 6));

        $funnel = [];
        if ($canInquiries) {
            $funnel[] = ['label' => ui_phrase('inquiries'), 'value' => $totalInquiries, 'is_percent' => false];
        }
        if ($canQuotations) {
            $funnel[] = ['label' => ui_phrase('quotations'), 'value' => $totalQuotations, 'is_percent' => false];
        }
        if ($canItineraries) {
            $funnel[] = ['label' => ui_phrase('itineraries'), 'value' => $totalItineraries, 'is_percent' => false];
        }
        if ($canBookings) {
            $funnel[] = ['label' => ui_phrase('bookings'), 'value' => $totalBookings, 'is_percent' => false];
        }
        if ($canBookings && $canInquiries) {
            $funnel[] = ['label' => ui_phrase('Conversion (%)'), 'value' => $kpis['conversion_rate'], 'is_percent' => true];
        }

        $inquiryByStatus = $canInquiries
            ? (clone $teamInquiryQuery)
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
            : collect();

        $managerApprovalQueue = $canQuotations
            ? (clone $teamPendingQuotations)
                ->where($excludeCreatorScope)
                ->whereDoesntHave('approvals', fn (Builder $q) => $q->where('user_id', (int) ($user?->id ?? 0)))
                ->whereRaw("{$nonCreatorApprovalCountSql} < 2")
                ->with('inquiry.customer:id,name')
                ->orderByRaw('validity_date IS NULL, validity_date ASC')
                ->latest('id')
                ->limit(8)
                ->get(['id', 'quotation_number', 'status', 'validity_date', 'final_amount', 'inquiry_id'])
            : collect();

        $quotationStatusCounts = $canQuotations
            ? $this->normalizeQuotationStatusCounts((clone $teamQuotationQuery)
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status'))
            : collect();

        $supervisorNotifications = \App\Support\InquirySupervisorNotifications::build([
            'unattended_inquiries' => $unattendedInquiryCount,
            'overdue_inquiries' => $overdueInquiryCount,
            'quotations_pending' => $quotationsPendingCount,
            'customer_followups_due' => $followUpsDueTodayCount,
            'overdue_followups' => (int) $kpis['overdue_followups'],
        ], [
            'inquiries' => route('inquiries.index'),
            'quotations' => route('quotations.index', ['status' => 'pending']),
        ]);

        $upcomingFollowUps = $canInquiries
            ? InquiryFollowUp::query()
                ->where('is_done', false)
                ->whereHas('inquiry', fn (Builder $query) => $query->whereIn('created_by', $teamIds))
                ->with('inquiry:id,inquiry_number')
                ->orderBy('due_date')
                ->limit(7)
                ->get()
            : collect();

        $recentInquiries = $canInquiries
            ? (clone $teamInquiryQuery)
                ->with('customer:id,name', 'creator:id,name')
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        return view('manager.dashboard', compact(
            'user',
            'kpis',
            'statsCards',
            'canInquiries',
            'canQuotations',
            'canItineraries',
            'canBookings',
            'funnel',
            'inquiryByStatus',
            'managerApprovalQueue',
            'recentInquiries',
            'upcomingFollowUps',
            'supervisorNotifications',
            'needsReservationApprovalCount',
            'needsManagerApprovalCount',
            'needsDirectorApprovalCount',
            'quotationStatusCounts'
        ));
    }

    private function normalizeQuotationStatusCounts($counts)
    {
        $normalized = collect();
        foreach ($counts as $status => $total) {
            $logicalStatus = QuotationStatusNormalizer::normalize((string) $status);
            $normalized[$logicalStatus] = (int) ($normalized[$logicalStatus] ?? 0) + (int) $total;
        }

        return $normalized;
    }
}

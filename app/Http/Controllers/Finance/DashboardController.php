<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $canInvoices = (bool) $user?->can('module.invoices.access');
        $now = Carbon::now();

        $monthlyTotal = $canInvoices
            ? Invoice::query()
                ->whereMonth('invoice_date', $now->month)
                ->whereYear('invoice_date', $now->year)
                ->sum('total_amount')
            : 0;

        $pendingInvoices = $canInvoices
            ? Invoice::query()
                ->where('status', 'issued')
                ->count()
            : 0;

        $overdueInvoices = $canInvoices
            ? Invoice::query()
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $now->toDateString())
                ->whereNotIn('status', ['paid', 'overpaid'])
                ->count()
            : 0;

        $recentInvoices = $canInvoices
            ? Invoice::query()
                ->with('booking.quotation:id,currency_code,currency_symbol,exchange_rate_to_idr')
                ->latest()
                ->limit(6)
                ->get(['id', 'booking_id', 'invoice_number', 'status', 'total_amount'])
            : collect();

        return view('finance.dashboard', compact(
            'monthlyTotal',
            'pendingInvoices',
            'overdueInvoices',
            'canInvoices',
            'recentInvoices'
        ));
    }
}

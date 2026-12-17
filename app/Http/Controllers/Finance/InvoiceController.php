<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\InvoiceLifecycleActionRequest;
use App\Http\Requests\Finance\UpdateInvoiceRequest;
use App\Http\Requests\Finance\StorePaymentRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly PaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(Invoice::STATUS_OPTIONS)],
            'invoice_type' => ['nullable', Rule::in(Invoice::TYPE_OPTIONS)],
        ]);

        $query = Invoice::query()->with(['booking.quotation.inquiry.customer', 'booking.quotation.inquiry.handledBy:id,name', 'generatedBy']);

        $query->when($request->input('q'), function ($q) use ($request) {
            $term = trim((string) $request->input('q'));
            if (mb_strlen($term) < 3) {
                return;
            }

            $q->where(function ($nested) use ($term) {
                $nested->where('invoice_number', 'like', "%{$term}%")
                    ->orWhereHas('booking', function ($booking) use ($term) {
                        $booking->where('booking_number', 'like', "%{$term}%")
                            ->orWhereHas('quotation', function ($quotation) use ($term) {
                                $quotation->where('quotation_number', 'like', "%{$term}%")
                                    ->orWhereHas('inquiry.customer', function ($customer) use ($term) {
                                        $customer->where('name', 'like', "%{$term}%");
                                    });
                            });
                    });
            });
        });

        $query->when($validated['invoice_type'] ?? null, fn ($q) => $q->where('invoice_type', $validated['invoice_type']));
        $query->when($request->input('invoice_from'), fn ($q) => $q->whereDate('invoice_date', '>=', $request->input('invoice_from')));
        $query->when($request->input('invoice_to'), fn ($q) => $q->whereDate('invoice_date', '<=', $request->input('invoice_to')));

        $invoiceStatusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();
        $invoiceTabs = [[
            'key' => 'all',
            'label' => ui_phrase('All'),
            'url' => route('invoices.index', request()->except(['status', 'page'])),
            'count' => array_sum($invoiceStatusCounts),
        ]];
        foreach (Invoice::STATUS_OPTIONS as $status) {
            $invoiceTabs[] = [
                'key' => $status,
                'label' => ui_phrase(str_replace('_', ' ', $status)),
                'url' => route('invoices.index', array_merge(request()->except(['status', 'page']), ['status' => $status])),
                'count' => (int) ($invoiceStatusCounts[$status] ?? 0),
            ];
        }
        $activeInvoiceStatus = (string) ($validated['status'] ?? 'all');
        $query->when($validated['status'] ?? null, fn ($q) => $q->where('status', $validated['status']));

        $perPage = (int) $request->input('per_page', 10);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 10;

        $summaryQuery = clone $query;
        $summaries = [
            'total' => (clone $summaryQuery)->count(),
            'proforma' => (clone $summaryQuery)->where('invoice_type', 'proforma')->count(),
            'final' => (clone $summaryQuery)->where('invoice_type', 'final')->count(),
            'unpaid_balance' => (float) ((clone $summaryQuery)->whereNotIn('status', ['paid', 'overpaid', 'void', 'cancelled'])->sum('balance_amount') ?? 0),
            'overdue' => (clone $summaryQuery)
                ->whereNotIn('status', ['paid', 'overpaid', 'void', 'cancelled'])
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
        ];

        $invoices = $query->latest()->paginate($perPage)->withQueryString();

        return view('modules.invoices.index', compact('invoices', 'summaries', 'invoiceTabs', 'activeInvoiceStatus'));
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['booking.items.quotationItem', 'booking.items.serviceable', 'booking.items.vendor', 'booking.items.adjustments', 'booking.additionalCharges', 'booking.adjustments', 'booking.quotation.inquiry.customer', 'generatedBy', 'payments.creator', 'payments.confirmer', 'payments.rejector', 'installments']);
        $canManageInvoice = $this->canManageInvoiceByInquiryHandler($invoice);
        $canRecordInvoicePayment = auth()->check()
            && (int) $invoice->generated_by === (int) auth()->id()
            && $invoice->canReceivePayment();

        return view('modules.invoices.show', compact('invoice', 'canManageInvoice', 'canRecordInvoicePayment'));
    }

    public function storePayment(StorePaymentRequest $request, Invoice $invoice)
    {
        $user = $request->user();
        abort_unless($user && (int) $invoice->generated_by === (int) $user->id, 403);

        $validated = $request->validated();
        abort_unless((int) $validated['invoice_id'] === (int) $invoice->id, 422);
        $type = (string) $validated['payment_type'];
        if (! $invoice->canReceivePayment($type)) {
            return back()->withErrors(['payment' => ui_phrase('Invoice cannot receive payment for current status.')]);
        }

        $validated['status'] = 'pending';
        $this->paymentService->createPayment($invoice, $validated, $request->file('proof_file'), (int) $user->id);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', ui_phrase('Payment recorded successfully and is awaiting confirmation.'));
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['booking.quotation.inquiry.customer', 'generatedBy']);
        if (! $this->canManageInvoiceByInquiryHandler($invoice)) {
            return $this->denyInvoiceMutation($invoice);
        }
        if (! $invoice->canBeEdited()) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('error', ui_phrase('Issued/paid/void/cancelled invoice cannot be edited directly.'));
        }

        return view('modules.invoices.edit', compact('invoice'));
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice)
    {
        if (! $this->canManageInvoiceByInquiryHandler($invoice)) {
            return $this->denyInvoiceMutation($invoice);
        }
        if (! $invoice->canBeEdited()) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('error', ui_phrase('Issued/paid/void/cancelled invoice cannot be edited directly.'));
        }

        $invoice->loadMissing('booking.quotation');
        $currencyCode = strtoupper((string) ($invoice->booking?->quotation?->currency_code ?? 'IDR'));
        $exchangeRate = $currencyCode === 'IDR'
            ? 1.0
            : \App\Support\Currency::snapshotRate($currencyCode, $invoice->booking?->quotation?->exchange_rate_to_idr);

        $validated = $request->validated();
        foreach (['subtotal', 'discount_amount', 'tax_amount'] as $amountField) {
            $validated[$amountField] = round(max(0, (float) ($validated[$amountField] ?? 0)) * $exchangeRate, 2);
        }

        $amounts = $this->invoiceService->computeAmounts(
            (float) ($validated['subtotal'] ?? 0),
            (float) ($validated['discount_amount'] ?? 0),
            (float) ($validated['tax_amount'] ?? 0),
            (float) ($invoice->paid_amount ?? 0),
        );

        $invoice->fill(array_merge($validated, $amounts));
        $invoice->recalculateBalance();
        $invoice->save();

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', ui_phrase('Invoice updated successfully.'));
    }

    public function issue(InvoiceLifecycleActionRequest $request, Invoice $invoice)
    {
        if (! $this->canManageInvoiceByInquiryHandler($invoice)) {
            return $this->denyInvoiceMutation($invoice);
        }
        if (! $invoice->canBeIssued()) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('error', ui_phrase('Only draft invoices without active payments can be issued.'));
        }
        $validated = $request->validated();
        try {
            $invoice = $this->invoiceService->issue(
                $invoice,
                (int) ($validated['installment_count'] ?? 1),
                $validated['first_due_date'] ?? null,
            );
        } catch (\RuntimeException $exception) {
            return redirect()->route('invoices.show', $invoice)->withErrors(['invoice' => ui_phrase($exception->getMessage())]);
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', ui_phrase('Invoice issued successfully.'));
    }

    public function void(InvoiceLifecycleActionRequest $request, Invoice $invoice)
    {
        if (! $this->canManageInvoiceByInquiryHandler($invoice)) {
            return $this->denyInvoiceMutation($invoice);
        }
        if (! $invoice->canBeVoided()) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('error', ui_phrase('Invoice cannot be voided after a payment has been recorded or its status has changed.'));
        }
        $invoice = $this->invoiceService->markVoid($invoice, (string) ($request->validated('notes') ?? ''));

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', ui_phrase('Invoice voided successfully.'));
    }

    public function cancel(InvoiceLifecycleActionRequest $request, Invoice $invoice)
    {
        if (! $this->canManageInvoiceByInquiryHandler($invoice)) {
            return $this->denyInvoiceMutation($invoice);
        }
        if (! $invoice->canBeCancelled()) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('error', ui_phrase('Invoice cannot be cancelled after a payment has been recorded or its status has changed.'));
        }
        $invoice = $this->invoiceService->cancel($invoice, (string) ($request->validated('notes') ?? ''));

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', ui_phrase('Invoice cancelled successfully.'));
    }

    private function canManageInvoiceByInquiryHandler(Invoice $invoice): bool
    {
        $user = auth()->user();
        if (! $user || ! $user->can('module.invoices.update')) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->hasAnyRole(['Administrator', 'Director', 'Finance', 'Finance Director'])) {
            return true;
        }

        $inquiry = $invoice->booking?->quotation?->inquiry;
        if (! $inquiry) {
            return true;
        }

        $handlerId = 0;
        if (Schema::hasColumn('inquiries', 'handled_by')) {
            $handlerId = (int) ($inquiry->handled_by ?? 0);
        }
        if ($handlerId <= 0 && Schema::hasColumn('inquiries', 'assigned_to')) {
            $handlerId = (int) ($inquiry->assigned_to ?? 0);
        }
        if ($handlerId <= 0 && Schema::hasColumn('inquiries', 'created_by')) {
            $handlerId = (int) ($inquiry->created_by ?? 0);
        }

        return $handlerId <= 0 || $handlerId === (int) $user->id;
    }

    private function denyInvoiceMutation(Invoice $invoice)
    {
        return redirect()
            ->route('invoices.show', $invoice)
            ->with('error', ui_phrase('You do not have permission to modify this invoice.'));
    }
}

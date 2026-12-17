<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\PaymentLifecycleActionRequest;
use App\Http\Requests\Finance\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\SettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly SettlementService $settlementService
    ) {}

    public function pendingCount(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->hasAnyRole(['Administrator', 'Director', 'Finance'])), 403);

        return response()->json([
            'count' => Payment::query()->where('status', 'pending')->count(),
        ]);
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(Payment::STATUS_OPTIONS)],
            'payment_type' => ['nullable', Rule::in(Payment::TYPE_OPTIONS)],
        ]);

        $query = Payment::query()->with(['invoice.booking.quotation.inquiry.customer', 'creator', 'confirmer', 'rejector']);
        $query->when($request->input('q'), function ($q) use ($request) {
            $term = (string) $request->input('q');
            $q->where('payment_number', 'like', "%{$term}%")
                ->orWhere('reference_number', 'like', "%{$term}%")
                ->orWhereHas('invoice', fn ($invoiceQ) => $invoiceQ->where('invoice_number', 'like', "%{$term}%"));
        });
        $query->when($validated['status'] ?? null, fn ($q) => $q->where('status', $validated['status']));
        $query->when($validated['payment_type'] ?? null, fn ($q) => $q->where('payment_type', $validated['payment_type']));
        $query->when($request->input('invoice_id'), fn ($q) => $q->where('invoice_id', (int) $request->input('invoice_id')));
        $query->when($request->input('payment_from'), fn ($q) => $q->whereDate('payment_date', '>=', $request->input('payment_from')));
        $query->when($request->input('payment_to'), fn ($q) => $q->whereDate('payment_date', '<=', $request->input('payment_to')));

        $perPage = (int) $request->input('per_page', 10);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 10;
        $summaryQuery = clone $query;
        $summaries = [
            'total' => (clone $summaryQuery)->count(),
            'pending' => (clone $summaryQuery)->where('status', 'pending')->count(),
            'confirmed' => (clone $summaryQuery)->where('status', 'confirmed')->count(),
            'rejected' => (clone $summaryQuery)->where('status', 'rejected')->count(),
            'cancelled' => (clone $summaryQuery)->where('status', 'cancelled')->count(),
        ];

        $payments = $query->latest()->paginate($perPage)->withQueryString();
        $paymentStatusActive = (string) $request->input('status', 'all');
        $paymentStatusTabs = $this->buildPaymentStatusTabs($request);
        $paymentRows = $this->buildPaymentIndexRows($payments);
        $perPageOptions = [10, 25, 50, 100];

        return view('modules.payments.index', compact(
            'payments',
            'summaries',
            'paymentStatusActive',
            'paymentStatusTabs',
            'paymentRows',
            'perPageOptions'
        ));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $canRecordForAnyInvoice = $user->isSuperAdmin()
            || $user->hasAnyRole(['Finance', 'Director']);
        $eligibleInvoices = $this->eligibleInvoicesQuery($user, $canRecordForAnyInvoice);
        $invoiceId = (int) $request->input('invoice_id');
        $invoice = $invoiceId > 0
            ? (clone $eligibleInvoices)->with('booking.quotation.inquiry.customer')->find($invoiceId)
            : null;
        $invoices = $eligibleInvoices
            ->with('booking.quotation.inquiry.customer')
            ->latest('id')
            ->limit(200)
            ->get();

        return view('modules.payments.create', compact('invoice', 'invoices'));
    }

    public function store(StorePaymentRequest $request)
    {
        $validated = $request->validated();
        $validated['status'] = 'pending';
        $user = $request->user();
        $canRecordForAnyInvoice = $user->isSuperAdmin()
            || $user->hasAnyRole(['Finance', 'Director']);
        $invoice = $this->eligibleInvoicesQuery($user, $canRecordForAnyInvoice)
            ->findOrFail((int) $validated['invoice_id']);
        $actorId = (int) (auth()->id() ?? 0);

        try {
            $payment = $this->paymentService->createPayment(
                $invoice,
                $validated,
                $request->file('proof_file'),
                $actorId
            );
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['payment' => ui_phrase($e->getMessage())]);
        }

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', ui_phrase('Payment recorded successfully.'));
    }

    private function eligibleInvoicesQuery($user, bool $canRecordForAnyInvoice)
    {
        return Invoice::query()
            ->when(! $canRecordForAnyInvoice, fn ($query) => $query->where('generated_by', (int) $user->id))
            ->where('balance_amount', '>', 0)
            ->whereIn('status', ['issued', 'partially_paid']);
    }

    public function show(Payment $payment)
    {
        $payment->load([
            'invoice.payments.creator',
            'invoice.booking.quotation.inquiry.customer',
            'invoice.booking.quotation.itinerary',
            'invoice.booking.quotation.items.serviceable',
            'invoice.booking.items.serviceable',
            'invoice.booking.items.vendor',
            'invoice.booking.items.voucher',
            'invoice.booking.items.latestBookingLog.creator',
            'invoice.booking.invoices.payments',
            'invoice.booking.adjustments.generatedInvoice',
            'creator',
            'confirmer',
            'rejector',
        ]);
        $booking = $payment->invoice?->booking;
        $booking?->items?->loadMorph('serviceable', [
            \App\Models\Activity::class => ['vendor'],
            \App\Models\FoodBeverage::class => ['vendor'],
            \App\Models\IslandTransfer::class => ['vendor'],
            \App\Models\TransportUnit::class => ['vendor'],
            \App\Models\HotelRoom::class => ['hotel'],
            \App\Models\TouristAttraction::class => ['destination'],
        ]);
        $settlementSummary = $booking ? $this->settlementService->calculateSettlementSummary($booking) : [];
        $hasIssuedCreditNote = $booking?->adjustments?->contains(function ($adjustment): bool {
            $creditInvoice = $adjustment->generatedInvoice;
            return $adjustment->isApplied()
                && in_array((string) ($adjustment->impact_type ?? ''), ['credit', 'refund'], true)
                && $creditInvoice
                && (string) $creditInvoice->invoice_type === 'credit_note'
                && in_array((string) $creditInvoice->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true);
        }) ?? false;
        $canRecordRefund = request()->user()?->can('payments.create')
            && $payment->isConfirmed()
            && $hasIssuedCreditNote
            && (float) ($settlementSummary['refundable_amount'] ?? 0) > 0
            && $payment->invoice?->canReceivePayment('refund');

        return view('modules.payments.show', compact('payment', 'canRecordRefund', 'settlementSummary'));
    }

    public function storeRefund(Request $request, Payment $payment)
    {
        abort_unless($request->user()?->can('payments.create'), 403);
        $payment->loadMissing(['invoice.booking.quotation', 'invoice.booking.adjustments.generatedInvoice']);
        $invoice = $payment->invoice;
        $booking = $invoice?->booking;
        abort_unless($payment->isConfirmed() && $invoice && $booking, 422);

        $hasIssuedCreditNote = $booking->adjustments->contains(function ($adjustment): bool {
            $creditInvoice = $adjustment->generatedInvoice;
            return $adjustment->isApplied()
                && in_array((string) ($adjustment->impact_type ?? ''), ['credit', 'refund'], true)
                && $creditInvoice
                && (string) $creditInvoice->invoice_type === 'credit_note'
                && in_array((string) $creditInvoice->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true);
        });
        $summary = $this->settlementService->calculateSettlementSummary($booking);
        abort_unless($hasIssuedCreditNote && (float) ($summary['refundable_amount'] ?? 0) > 0, 422);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'method' => ['nullable', 'string', 'max:100'],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $currencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')) ?: 'IDR';
        $exchangeRate = \App\Support\Currency::snapshotRate($currencyCode, $booking->quotation?->exchange_rate_to_idr);
        try {
            $refund = DB::transaction(function () use ($booking, $invoice, $payment, $validated, $currencyCode, $exchangeRate, $request) {
                Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
                $freshBooking = Booking::query()
                    ->with(['quotation', 'invoices.payments', 'adjustments.generatedInvoice'])
                    ->findOrFail($booking->id);
                $freshSummary = $this->settlementService->calculateSettlementSummary($freshBooking);
                if ((float) $validated['amount'] * $exchangeRate > (float) ($freshSummary['refundable_amount'] ?? 0)) {
                    throw new \RuntimeException('Refund cannot exceed the booking overpaid amount.');
                }

                $freshInvoice = Invoice::query()->findOrFail($invoice->id);
                return $this->paymentService->createPayment($freshInvoice, array_merge($validated, [
                    'payment_type' => 'refund',
                    'currency_code' => $currencyCode,
                    'status' => 'pending',
                    'notes' => trim((string) ($validated['notes'] ?? ''))."\nRefund for payment {$payment->payment_number}",
                ]), $request->file('proof_file'), (int) $request->user()->id);
            });
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['amount' => ui_phrase($e->getMessage())]);
        }

        return redirect()->route('payments.show', $refund)
            ->with('success', ui_phrase('Refund recorded and is awaiting confirmation.'));
    }

    public function proof(Payment $payment)
    {
        abort_unless(trim((string) $payment->proof_path) !== '', 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($payment->proof_path), 404);

        $path = $disk->path($payment->proof_path);
        $mimeType = $disk->mimeType($payment->proof_path) ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function confirm(PaymentLifecycleActionRequest $request, Payment $payment)
    {
        try {
            $payment = $this->paymentService->confirmPayment($payment, (int) (auth()->id() ?? 0));
        } catch (Throwable $e) {
            return back()->withErrors(['payment' => ui_phrase($e->getMessage())]);
        }

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', ui_phrase('Payment confirmed successfully.'));
    }

    public function reject(PaymentLifecycleActionRequest $request, Payment $payment)
    {
        try {
            $payment = $this->paymentService->rejectPayment(
                $payment,
                (int) (auth()->id() ?? 0),
                (string) ($request->validated('rejection_reason') ?? $request->validated('notes') ?? '')
            );
        } catch (Throwable $e) {
            return back()->withErrors(['payment' => ui_phrase($e->getMessage())]);
        }

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', ui_phrase('Payment rejected successfully.'));
    }

    public function cancel(PaymentLifecycleActionRequest $request, Payment $payment)
    {
        try {
            $payment = $this->paymentService->cancelPayment(
                $payment,
                (int) (auth()->id() ?? 0),
                (string) ($request->validated('notes') ?? '')
            );
        } catch (Throwable $e) {
            return back()->withErrors(['payment' => ui_phrase($e->getMessage())]);
        }

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', ui_phrase('Payment cancelled successfully.'));
    }

    private function buildPaymentStatusTabs(Request $request): array
    {
        return collect(Payment::STATUS_OPTIONS)
            ->map(fn ($status) => [
                'key' => (string) $status,
                'label' => ui_phrase((string) $status),
                'url' => route('payments.index', array_merge($request->except(['page']), ['status' => $status])),
            ])
            ->prepend([
                'key' => 'all',
                'label' => ui_phrase('All'),
                'url' => route('payments.index', $request->except(['page', 'status'])),
            ])
            ->values()
            ->all();
    }

    private function buildPaymentIndexRows($payments): array
    {
        return $payments->getCollection()->map(function (Payment $payment): array {
            $quotation = $payment->invoice?->booking?->quotation;
            $quotationCurrencyCode = strtoupper((string) ($quotation?->currency_code ?? 'IDR')) ?: 'IDR';
            $paymentStorageCurrencyCode = strtoupper((string) ($payment->currency_code ?? 'IDR')) ?: 'IDR';
            $paymentStorageRate = $payment->exchange_rate_to_idr;
            if (($paymentStorageRate === null || (float) $paymentStorageRate <= 0)
                && $paymentStorageCurrencyCode === $quotationCurrencyCode) {
                $paymentStorageRate = $quotation?->exchange_rate_to_idr;
            }
            $paymentStorageRate = \App\Support\Currency::snapshotRate($paymentStorageCurrencyCode, $paymentStorageRate);
            $amountIdr = $payment->amount_idr !== null
                ? (float) $payment->amount_idr
                : (float) ($payment->amount ?? 0) * $paymentStorageRate;

            return [
                'payment' => $payment,
                'payment_number' => (string) ($payment->payment_number ?? '-'),
                'invoice_number' => trim((string) ($payment->invoice?->invoice_number ?? '')) !== ''
                    ? (string) $payment->invoice->invoice_number
                    : '-',
                'order_number' => trim((string) ($quotation?->order_number ?? '')) !== ''
                    ? (string) $quotation->order_number
                    : '-',
                'customer_name' => trim((string) ($quotation?->inquiry?->customer?->name ?? '')) !== ''
                    ? (string) $quotation->inquiry->customer->name
                    : '-',
                'amount_idr' => $amountIdr,
                'currency_code' => $quotationCurrencyCode,
                'currency_symbol' => \App\Support\Currency::symbol($quotationCurrencyCode, $quotation?->currency_symbol),
                'payment_type' => (string) ($payment->payment_type ?? 'full_payment'),
                'status' => (string) ($payment->status ?? 'pending'),
                'show_url' => route('payments.show', $payment),
            ];
        })->all();
    }
}

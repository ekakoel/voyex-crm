<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\QuotationVoucher;
use App\Services\QuotationVoucherPdfService;
use App\Services\QuotationVoucherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuotationVoucherController extends Controller
{
    public function __construct(
        private readonly QuotationVoucherService $voucherService,
        private readonly QuotationVoucherPdfService $pdfService
    ) {
    }

    public function generate(Request $request, Quotation $quotation, QuotationItem $item)
    {
        abort_unless((int) $item->quotation_id === (int) $quotation->id, 404);
        $this->authorize('update', $quotation);

        try {
            $voucher = $this->voucherService->generateForItem($quotation, $item, $request->user());
            // PDF is now generated atomically during voucher creation
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        } catch (\RuntimeException $exception) {
            report($exception);

            $message = $exception->getMessage();
            if (str_contains($message, 'GD extension')) {
                return back()->with('error', $message);
            }

            return back()->with('error', 'Voucher generation failed because the PDF could not be created or stored. No voucher has been issued.');
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', 'Voucher generation failed because the PDF could not be created or stored. No voucher has been issued.');
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', ui_phrase('Service voucher generated successfully: :number', [
                'number' => $voucher->voucher_number,
            ]));
    }

    public function pdf(Request $request, Quotation $quotation, QuotationVoucher $voucher)
    {
        abort_unless((int) $voucher->quotation_id === (int) $quotation->id, 404);

        $path = $voucher->pdf_path;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'PDF not found for this voucher. Please contact administrator.');
        }

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function download(Request $request, Quotation $quotation, QuotationVoucher $voucher)
    {
        abort_unless((int) $voucher->quotation_id === (int) $quotation->id, 404);

        $path = $voucher->pdf_path;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'PDF not found for this voucher. Please contact administrator.');
        }

        return response()->download(
            Storage::disk('local')->path($path),
            $this->pdfService->downloadName($voucher),
            ['Content-Type' => 'application/pdf']
        );
    }

    public function voucher()
    {
        $quotation = Quotation::findOrFail(375);
        $company = CompanySetting::findOrFail(1);
        $voucher = $quotation->vouchers()->firstOrFail();

        return view('pdf.quotation-voucher', compact('quotation', 'voucher','company'));
    }
}

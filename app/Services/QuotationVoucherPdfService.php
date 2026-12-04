<?php

namespace App\Services;

use App\Models\QuotationVoucher;
use App\Support\CompanySettingsCache;
use Illuminate\Support\Facades\Storage;
use PDF;

class QuotationVoucherPdfService
{
    public function ensurePdf(QuotationVoucher $voucher): string
    {
        $voucher->loadMissing([
            'quotation.inquiry.customer',
            'issuedBy:id,name',
        ]);

        $existingPath = trim((string) ($voucher->pdf_path ?? ''));
        if ($existingPath !== '' && Storage::disk('local')->exists($existingPath)) {
            return $existingPath;
        }

        $path = $this->buildPath($voucher);
        $pdf = $this->generatePdfFromVoucher($voucher);

        Storage::disk('local')->put($path, $pdf->output());

        $voucher->forceFill(['pdf_path' => $path])->save();

        return $path;
    }

    public function generatePdfFromVoucher(QuotationVoucher $voucher)
    {
        $data = [
            'voucher' => $voucher,
            'quotation' => $voucher->quotation,
            'company' => CompanySettingsCache::get(),
        ];

        return $this->generatePdf($data);
    }

    public function generatePdf(array $data)
    {
        // Ensure voucher is an object with property access for the blade template
        if (isset($data['voucher']) && is_array($data['voucher'])) {
            $data['voucher'] = $this->createVoucherObject($data['voucher']);
        }

        return PDF::loadView('pdf.quotation-voucher', $data);
    }

    /**
     * Create a voucher object from array data for PDF generation before persistence.
     */
    private function createVoucherObject(array $data): object
    {
        $voucher = new class($data) {
            public function __construct(private array $data) {}

            public function __get(string $name): mixed
            {
                return $this->data[$name] ?? null;
            }

            public function __isset(string $name): bool
            {
                return isset($this->data[$name]);
            }
        };

        return $voucher;
    }

    public function buildPath(QuotationVoucher $voucher): string
    {
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $voucher->voucher_number) ?: (string) $voucher->id;

        return 'vouchers/quotations/' . (int) $voucher->quotation_id . '/' . $safeNumber . '.pdf';
    }

    public function buildPathFromData(string $voucherNumber, int $quotationId): string
    {
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', $voucherNumber) ?: 'voucher';

        return 'vouchers/quotations/' . $quotationId . '/' . $safeNumber . '.pdf';
    }

    public function downloadName(QuotationVoucher $voucher): string
    {
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $voucher->voucher_number) ?: 'voucher';

        return $safeNumber . '.pdf';
    }
}

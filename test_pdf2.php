<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\QuotationVoucher;
use App\Services\QuotationVoucherPdfService;
use Illuminate\Support\Facades\Storage;

$voucher = QuotationVoucher::first();
if (!$voucher) {
    echo "No voucher found\n";
    exit;
}

echo "Testing voucher: " . $voucher->voucher_number . "\n";

try {
    $service = new QuotationVoucherPdfService();
    $pdf = $service->generatePdfFromVoucher($voucher);
    $output = $pdf->output();
    echo "PDF generated successfully, size: " . strlen($output) . "\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
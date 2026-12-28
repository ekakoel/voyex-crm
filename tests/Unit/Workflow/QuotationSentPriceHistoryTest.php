<?php

namespace Tests\Unit\Workflow;

use App\Http\Controllers\Sales\QuotationValidationController;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Services\QuotationValidationService;
use ReflectionMethod;
use Tests\TestCase;

class QuotationSentPriceHistoryTest extends TestCase
{
    public function test_quotation_detects_sent_history_from_timestamp_status_or_send_flag(): void
    {
        $draft = new Quotation(['status' => Quotation::STATUS_DRAFT]);
        $this->assertFalse($draft->hasBeenSent());

        $sentByTimestamp = (new Quotation())->forceFill([
            'status' => Quotation::STATUS_NEED_REVALIDATION,
            'last_sent_at' => now(),
        ]);
        $this->assertTrue($sentByTimestamp->hasBeenSent());
        $this->assertTrue($sentByTimestamp->isLockedForDirectEdit());

        $sentByFlag = (new Quotation())->forceFill([
            'status' => Quotation::STATUS_NEED_REVALIDATION,
            'send_status' => 'sent',
        ]);
        $this->assertTrue($sentByFlag->hasBeenSent());

        $sentByLegacyStatus = new Quotation([
            'status' => Quotation::STATUS_REVISION_REQUESTED,
        ]);
        $this->assertTrue($sentByLegacyStatus->hasBeenSent());
    }

    public function test_master_rate_sync_does_not_mutate_a_previously_sent_quotation(): void
    {
        $quotation = (new Quotation())->forceFill([
            'status' => Quotation::STATUS_NEED_REVALIDATION,
            'last_sent_at' => now()->subDay(),
        ]);
        $item = new QuotationItem();

        $method = new ReflectionMethod(QuotationValidationService::class, 'syncRateFromMasterForItem');
        $method->setAccessible(true);

        $this->assertFalse($method->invoke(app(QuotationValidationService::class), $item, $quotation));
    }

    public function test_sent_quotation_must_be_revised_before_revalidation(): void
    {
        $quotation = (new Quotation())->forceFill([
            'status' => Quotation::STATUS_NEED_REVALIDATION,
            'last_sent_at' => now()->subDay(),
        ]);

        $controller = app(QuotationValidationController::class);
        $lockedMethod = new ReflectionMethod(QuotationValidationController::class, 'isValidationLocked');
        $lockedMethod->setAccessible(true);
        $messageMethod = new ReflectionMethod(QuotationValidationController::class, 'validationLockedMessage');
        $messageMethod->setAccessible(true);

        $this->assertTrue($lockedMethod->invoke($controller, $quotation));
        $this->assertStringContainsString(
            'Create a new revision',
            $messageMethod->invoke($controller, $quotation)
        );
    }
}

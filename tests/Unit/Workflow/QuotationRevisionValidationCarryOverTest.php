<?php

namespace Tests\Unit\Workflow;

use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Services\ActivityAuditLogger;
use App\Services\QuotationRevisionService;
use App\Services\QuotationValidationService;
use App\Services\Quotation\QuotationRevisionService as CurrentQuotationRevisionService;
use App\Services\Quotation\QuotationValidationService as CurrentQuotationValidationService;
use App\Services\Quotation\QuotationWorkflowService as CurrentQuotationWorkflowService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** @group schema-isolated */
class QuotationRevisionValidationCarryOverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        foreach (['quotation_revisions', 'quotation_items', 'quotations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('quotations', function (Blueprint $table): void {
            $table->id();
            $table->string('quotation_number')->nullable();
            $table->string('order_number')->nullable();
            $table->unsignedBigInteger('inquiry_id')->nullable()->unique();
            $table->unsignedBigInteger('itinerary_id')->nullable();
            $table->unsignedBigInteger('revision_of_id')->nullable();
            $table->unsignedInteger('revision_number')->nullable();
            $table->boolean('is_current_revision')->default(true);
            $table->text('revision_reason')->nullable();
            $table->string('status', 80)->nullable();
            $table->string('validation_status', 80)->nullable();
            $table->string('send_status', 80)->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->date('validity_date')->nullable();
            $table->date('service_date')->nullable();
            $table->unsignedInteger('pax_adult')->default(0);
            $table->unsignedInteger('pax_child')->default(0);
            $table->decimal('sub_total', 15, 2)->default(0);
            $table->string('discount_type', 20)->nullable();
            $table->decimal('discount_value', 15, 2)->default(0);
            $table->decimal('final_amount', 15, 2)->default(0);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_note')->nullable();
            $table->unsignedBigInteger('approval_note_by')->nullable();
            $table->timestamp('approval_note_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->unsignedBigInteger('validated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('quotation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->string('description')->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('contract_rate', 15, 2)->default(0);
            $table->string('markup_type', 20)->nullable();
            $table->decimal('markup', 15, 2)->default(0);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->string('discount_type', 20)->nullable();
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->string('serviceable_type')->nullable();
            $table->unsignedBigInteger('serviceable_id')->nullable();
            $table->unsignedInteger('day_number')->nullable();
            $table->json('serviceable_meta')->nullable();
            $table->string('itinerary_item_type')->nullable();
            $table->date('service_date')->nullable();
            $table->string('status')->nullable();
            $table->string('cancellation_fee_type')->nullable();
            $table->decimal('cancellation_fee_value', 15, 2)->nullable();
            $table->decimal('cancellation_fee_amount', 15, 2)->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('actual_used_at')->nullable();
            $table->unsignedBigInteger('replaced_by_item_id')->nullable();
            $table->boolean('is_validation_required')->default(false);
            $table->boolean('is_validated')->default(false);
            $table->timestamp('validated_at')->nullable();
            $table->unsignedBigInteger('validated_by')->nullable();
            $table->text('validation_notes')->nullable();
            $table->decimal('last_validated_contract_rate', 15, 2)->nullable();
            $table->string('last_validated_markup_type')->nullable();
            $table->decimal('last_validated_markup', 15, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('quotation_id')->nullable();
            $table->unsignedBigInteger('parent_quotation_id')->nullable();
            $table->unsignedBigInteger('created_from_revision_id')->nullable();
            $table->string('quotation_number')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->text('revision_reason')->nullable();
            $table->unsignedBigInteger('revision_requested_by')->nullable();
            $table->timestamp('revision_requested_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['quotation_revisions', 'quotation_items', 'quotations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        parent::tearDown();
    }

    public function test_revision_carries_validated_state_for_existing_items(): void
    {
        $quotation = Quotation::withoutActivityLogging(fn () => Quotation::query()->create([
            'quotation_number' => 'QTN-TEST',
            'status' => Quotation::STATUS_SENT,
            'send_status' => 'sent',
            'last_sent_at' => now()->subDay(),
            'validation_status' => QuotationValidationService::STATUS_VALID,
            'validity_date' => now()->addDays(7)->toDateString(),
            'service_date' => now()->addDays(14)->toDateString(),
            'pax_adult' => 2,
            'final_amount' => 125,
        ]));

        $validatedAt = now()->subDay();
        $quotation->items()->create([
            'description' => 'Validated transfer',
            'qty' => 1,
            'contract_rate' => 100,
            'markup_type' => 'fixed',
            'markup' => 25,
            'unit_price' => 125,
            'total' => 125,
            'status' => QuotationItem::STATUS_VALIDATED,
            'is_validation_required' => true,
            'is_validated' => true,
            'validated_at' => $validatedAt,
            'validated_by' => 9,
            'validation_notes' => 'Vendor confirmed once.',
            'last_validated_contract_rate' => 100,
            'last_validated_markup_type' => 'fixed',
            'last_validated_markup' => 25,
        ]);

        $auditLogger = $this->mock(ActivityAuditLogger::class);
        $auditLogger->shouldReceive('logCreated')->once();

        $validationService = $this->mock(QuotationValidationService::class);
        $validationService->shouldReceive('syncValidationRequirementsAndMasterRates')->once();

        $revision = app(QuotationRevisionService::class)->createRevisionFromQuotation($quotation, [
            'revision_reason' => 'Customer requested additional service.',
        ]);

        $item = $revision->items()->firstOrFail();
        $this->assertTrue((bool) $item->is_validation_required);
        $this->assertTrue((bool) $item->is_validated);
        $this->assertSame(9, (int) $item->validated_by);
        $this->assertSame('Vendor confirmed once.', $item->validation_notes);
        $this->assertSame(QuotationItem::STATUS_VALIDATED, $item->status);
        $this->assertSame(100.0, (float) $item->last_validated_contract_rate);
    }

    public function test_vendor_price_revalidation_revision_resets_existing_item_validation(): void
    {
        $quotation = Quotation::withoutActivityLogging(fn () => Quotation::query()->create([
            'quotation_number' => 'QTN-REVALIDATE',
            'inquiry_id' => 42,
            'status' => Quotation::STATUS_SENT,
            'send_status' => 'sent',
            'last_sent_at' => now()->subDay(),
            'validation_status' => QuotationValidationService::STATUS_VALID,
            'validity_date' => now()->addDays(7)->toDateString(),
            'service_date' => now()->addDays(14)->toDateString(),
            'pax_adult' => 2,
            'final_amount' => 125,
        ]));

        // send_status/last_sent_at are intentionally set with forceFill because
        // they are workflow-managed fields, not ordinary mass-assignable inputs.
        $quotation->forceFill([
            'send_status' => 'sent',
            'last_sent_at' => now()->subDay(),
        ]);
        Quotation::withoutActivityLogging(fn () => $quotation->save());
        $quotation->refresh();
        $this->assertTrue($quotation->hasBeenSent(), 'The fixture must represent a previously sent quotation.');

        $quotation->items()->create([
            'description' => 'Validated transfer',
            'qty' => 1,
            'contract_rate' => 100,
            'markup_type' => 'fixed',
            'markup' => 25,
            'unit_price' => 125,
            'total' => 125,
            'status' => QuotationItem::STATUS_VALIDATED,
            'is_validation_required' => true,
            'is_validated' => true,
            'validated_at' => now()->subDay(),
            'validated_by' => 9,
            'validation_notes' => 'Previously confirmed.',
            'last_validated_contract_rate' => 100,
            'last_validated_markup_type' => 'fixed',
            'last_validated_markup' => 25,
        ]);

        $validationService = $this->mock(CurrentQuotationValidationService::class);
        $validationService->shouldReceive('syncValidationStatus')->once();

        $workflowService = $this->mock(CurrentQuotationWorkflowService::class);
        $workflowService->shouldReceive('syncDimensions')->once();

        $revision = app(CurrentQuotationRevisionService::class)->createRevisionFromQuotation($quotation, [
            'revision_reason' => 'Vendor price revalidation.',
            'status' => Quotation::STATUS_NEED_VALIDATION,
            'validation_status' => QuotationValidationService::STATUS_PENDING,
            'force_revalidation' => true,
        ]);

        $item = $revision->items()->firstOrFail();
        $this->assertSame((int) $quotation->id, (int) $revision->id, 'A revision must update the existing quotation row.');
        $this->assertSame(42, (int) $revision->inquiry_id, 'The one-to-one Inquiry link must remain attached to the quotation.');
        $this->assertSame(1, Quotation::query()->count(), 'Revision must not create a second quotation for the same Inquiry.');
        $this->assertSame(2, (int) $revision->revision_number);
        $this->assertSame(Quotation::STATUS_NEED_VALIDATION, $revision->status);
        $this->assertFalse($revision->hasBeenSent(), 'The active revision must be eligible for fresh validation.');
        $this->assertNull($revision->send_status);
        $this->assertNull($revision->last_sent_at);
        $this->assertTrue((bool) $item->is_validation_required);
        $this->assertFalse((bool) $item->is_validated);
        $this->assertSame(QuotationItem::STATUS_ACTIVE, $item->status);
        $this->assertNull($item->validated_at);
        $this->assertNull($item->validated_by);
        $this->assertSame('Vendor price revalidation required.', $item->validation_notes);

        $history = DB::table('quotation_revisions')->where('quotation_id', $quotation->id)->where('version', 2)->first();
        $this->assertNotNull($history);
        $snapshot = json_decode((string) $history->metadata, true);
        $this->assertSame(Quotation::STATUS_SENT, $snapshot['snapshot']['quotation']['status']);
        $this->assertSame('sent', $snapshot['snapshot']['quotation']['send_status']);
        $this->assertNotEmpty($snapshot['snapshot']['quotation']['last_sent_at']);
        $this->assertTrue((bool) $snapshot['snapshot']['items'][0]['is_validated']);
    }

    public function test_vendor_price_revalidation_invalidates_validated_items_on_unsent_quotation(): void
    {
        $quotation = Quotation::withoutActivityLogging(fn () => Quotation::query()->create([
            'quotation_number' => 'QTN-DRAFT-REVALIDATE',
            'status' => Quotation::STATUS_NEED_VALIDATION,
            'validation_status' => QuotationValidationService::STATUS_VALID,
            'validity_date' => now()->addDays(7)->toDateString(),
            'service_date' => now()->addDays(14)->toDateString(),
            'pax_adult' => 2,
            'final_amount' => 125,
        ]));

        $item = $quotation->items()->create([
            'description' => 'Draft transfer',
            'qty' => 1,
            'contract_rate' => 100,
            'markup_type' => 'fixed',
            'markup' => 25,
            'unit_price' => 125,
            'total' => 125,
            'serviceable_type' => \App\Models\Activity::class,
            'serviceable_id' => 123,
            'is_validation_required' => true,
            'is_validated' => true,
            'validated_at' => now()->subDay(),
            'validated_by' => 9,
            'validation_notes' => 'Previously confirmed.',
        ]);

        $invalidated = app(QuotationValidationService::class)
            ->invalidateItemsForVendorPriceRevalidation($quotation);

        $item->refresh();
        $quotation->refresh();

        $this->assertSame(1, $invalidated);
        $this->assertTrue((bool) $item->is_validation_required);
        $this->assertFalse((bool) $item->is_validated);
        $this->assertNull($item->validated_at);
        $this->assertNull($item->validated_by);
        $this->assertSame('Vendor price revalidation required.', $item->validation_notes);
        $this->assertSame('needs_revalidation', $quotation->validation_status);
    }

    public function test_quotation_can_create_multiple_revisions_before_approval(): void
    {
        $quotation = Quotation::withoutActivityLogging(fn () => Quotation::query()->create([
            'quotation_number' => 'QTN-MULTI',
            'inquiry_id' => 77,
            'revision_number' => 1,
            'is_current_revision' => true,
            'status' => Quotation::STATUS_SENT,
            'send_status' => 'sent',
            'last_sent_at' => now()->subDay(),
            'validation_status' => QuotationValidationService::STATUS_VALID,
            'validity_date' => now()->addDays(7)->toDateString(),
            'service_date' => now()->addDays(14)->toDateString(),
            'pax_adult' => 2,
            'final_amount' => 125,
        ]));

        $quotation->items()->create([
            'description' => 'Validated transfer',
            'qty' => 1,
            'contract_rate' => 100,
            'markup_type' => 'fixed',
            'markup' => 25,
            'unit_price' => 125,
            'total' => 125,
            'status' => QuotationItem::STATUS_VALIDATED,
            'is_validation_required' => true,
            'is_validated' => true,
            'validated_at' => now()->subDay(),
            'validated_by' => 9,
            'last_validated_contract_rate' => 100,
            'last_validated_markup_type' => 'fixed',
            'last_validated_markup' => 25,
        ]);

        $validationService = $this->mock(CurrentQuotationValidationService::class);
        $validationService->shouldReceive('syncValidationStatus')->twice();

        $workflowService = $this->mock(CurrentQuotationWorkflowService::class);
        $workflowService->shouldReceive('syncDimensions')->twice();

        $revisionService = app(CurrentQuotationRevisionService::class);
        $revisionOne = $revisionService->createRevisionFromQuotation($quotation, [
            'status' => Quotation::STATUS_UNDER_REVISION,
            'revision_reason' => 'Vendor contract revalidation.',
            'force_revalidation' => true,
        ]);
        $revisionTwo = $revisionService->createRevisionFromQuotation($revisionOne, [
            'status' => Quotation::STATUS_UNDER_REVISION,
            'revision_reason' => 'Customer requested hotel change.',
            'force_revalidation' => true,
        ]);

        $this->assertSame((int) $quotation->id, (int) $revisionOne->id);
        $this->assertSame((int) $quotation->id, (int) $revisionTwo->id);
        $this->assertSame(77, (int) $revisionTwo->inquiry_id);
        $this->assertSame(1, Quotation::query()->count());
        $this->assertSame(2, (int) $revisionOne->revision_number);
        $this->assertSame(3, (int) $revisionTwo->revision_number);
        $this->assertTrue((bool) $revisionTwo->is_current_revision);
        $this->assertFalse($revisionTwo->hasBeenSent());
        $this->assertSame([2, 3], DB::table('quotation_revisions')
            ->where('quotation_id', $quotation->id)
            ->orderBy('version')
            ->pluck('version')
            ->map(fn ($version): int => (int) $version)
            ->all());
    }
}

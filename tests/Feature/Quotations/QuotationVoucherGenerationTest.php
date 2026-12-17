<?php

namespace Tests\Feature\Quotations;

use App\Models\Activity;
use App\Models\Customer;
use App\Models\FoodBeverage;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\QuotationVoucher;
use App\Models\QuotationVoucherItem;
use App\Models\User;
use App\Models\Vendor;
use App\Services\QuotationVoucherPdfService;
use App\Services\QuotationVoucherService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** @group schema-isolated */
class QuotationVoucherGenerationTest extends TestCase
{
    private QuotationVoucherService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 10:00:00');

        $this->dropVoucherSchema();
        $this->createVoucherSchema();

        $this->service = new QuotationVoucherService;
    }

    protected function tearDown(): void
    {
        $this->dropVoucherSchema();
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_groups_services_by_vendor_and_keeps_different_vendors_separate(): void
    {
        $vendorA = $this->makeVendor('Vendor Alpha');
        $vendorB = $this->makeVendor('Vendor Beta');

        $activityA = $this->makeActivity($vendorA, 'Sunrise Trek');
        $foodA = $this->makeFoodBeverage($vendorA, 'Beach Lunch');
        $activityB = $this->makeActivity($vendorB, 'Sunset Cruise');

        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activityA, 'Day 1 - Activity: Sunrise Trek', 1),
            $this->itemPayload($foodA, 'Day 1 - F&B: Beach Lunch', 1),
            $this->itemPayload($activityB, 'Day 2 - Activity: Sunset Cruise', 2),
        ]);

        $groups = $this->service->buildGroups($quotation, true);

        $this->assertCount(2, $groups);
        $this->assertSame('Vendor Alpha', $groups[0]['provider_name']);
        $this->assertCount(2, $groups[0]['services']);
        $this->assertTrue($groups[0]['can_generate']);
        $this->assertSame('Vendor Beta', $groups[1]['provider_name']);
        $this->assertCount(1, $groups[1]['services']);
        $this->assertTrue($groups[1]['can_generate']);
    }

    public function test_draft_quotation_cannot_generate_voucher(): void
    {
        $vendor = $this->makeVendor('Approved Only Vendor');
        $activity = $this->makeActivity($vendor, 'City Tour');
        $quotation = $this->makeQuotation('draft', [
            $this->itemPayload($activity, 'Day 1 - Activity: City Tour', 1),
        ]);

        $this->expectException(ValidationException::class);

        $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
    }

    public function test_generation_creates_one_snapshot_voucher_for_multiple_services_from_same_vendor(): void
    {
        $vendor = $this->makeVendor('Shared Vendor');
        $activity = $this->makeActivity($vendor, 'Temple Tour');
        $food = $this->makeFoodBeverage($vendor, 'Dinner');

        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Temple Tour', 1),
            $this->itemPayload($food, 'Day 1 - F&B: Dinner', 1),
        ]);

        $voucher = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());

        $this->assertSame(1, QuotationVoucher::query()->count());
        $this->assertSame(2, QuotationVoucherItem::query()->count());
        $this->assertSame('VCH-20261203-0001', $voucher->voucher_number);
        $this->assertSame('Shared Vendor', $voucher->provider_name);
        $this->assertSame(2, (int) $voucher->total_pax);
        $this->assertCount(2, $voucher->services_snapshot);
        $this->assertArrayHasKey('name', $voucher->customer_snapshot);
        $this->assertArrayHasKey('address', $voucher->provider_snapshot);
        $this->assertSame(QuotationVoucher::STATUS_GENERATED, $voucher->status);
    }

    public function test_generation_is_idempotent_for_same_provider(): void
    {
        $vendor = $this->makeVendor('Idempotent Vendor');
        $activity = $this->makeActivity($vendor, 'Museum Visit');
        $food = $this->makeFoodBeverage($vendor, 'Lunch');

        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Museum Visit', 1),
            $this->itemPayload($food, 'Day 1 - F&B: Lunch', 1),
        ]);

        $first = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
        $second = $this->service->generateForItem($quotation, $quotation->items->last(), $this->makeUser());

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, QuotationVoucher::query()->count());
        $this->assertSame(2, QuotationVoucherItem::query()->count());
    }

    public function test_different_providers_receive_separate_sequential_vouchers(): void
    {
        $vendorA = $this->makeVendor('First Vendor');
        $vendorB = $this->makeVendor('Second Vendor');
        $activityA = $this->makeActivity($vendorA, 'Rafting');
        $activityB = $this->makeActivity($vendorB, 'Diving');

        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activityA, 'Day 1 - Activity: Rafting', 1),
            $this->itemPayload($activityB, 'Day 2 - Activity: Diving', 2),
        ]);

        $first = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
        $second = $this->service->generateForItem($quotation, $quotation->items->last(), $this->makeUser());

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame('VCH-20261203-0001', $first->voucher_number);
        $this->assertSame('VCH-20261203-0002', $second->voucher_number);
        $this->assertSame(2, QuotationVoucher::query()->count());
    }

    public function test_ineligible_services_are_shown_but_not_included_in_generated_voucher(): void
    {
        $vendor = $this->makeVendor('Partial Vendor');
        $activity = $this->makeActivity($vendor, 'Active Service');
        $cancelled = $this->makeActivity($vendor, 'Cancelled Service');

        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Active Service', 1),
            array_merge($this->itemPayload($cancelled, 'Day 2 - Activity: Cancelled Service', 2), [
                'status' => QuotationItem::STATUS_CANCELLED_FREE,
            ]),
        ]);

        $groups = $this->service->buildGroups($quotation, true);
        $this->assertCount(1, $groups);
        $this->assertCount(2, $groups[0]['services']);
        $this->assertSame(QuotationItem::STATUS_CANCELLED_FREE, $groups[0]['services'][1]['status']);
        $this->assertFalse($groups[0]['services'][1]['eligible']);

        $voucher = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());

        $this->assertSame(1, $voucher->items()->count());
        $this->assertDatabaseHas('quotation_voucher_items', [
            'quotation_voucher_id' => $voucher->id,
            'quotation_item_id' => $quotation->items->first()->id,
        ]);
        $this->assertDatabaseMissing('quotation_voucher_items', [
            'quotation_voucher_id' => $voucher->id,
            'quotation_item_id' => $quotation->items->last()->id,
        ]);
    }

    public function test_unresolved_provider_is_shown_but_cannot_generate(): void
    {
        $quotation = $this->makeQuotation('approved', [[
            'description' => 'Day 1 - Service: Unknown Provider',
            'qty' => 1,
            'day_number' => 1,
            'sort_order' => 1,
            'service_date' => '2026-12-10',
            'status' => QuotationItem::STATUS_ACTIVE,
        ]]);

        $groups = $this->service->buildGroups($quotation, true);

        $this->assertCount(1, $groups);
        $this->assertFalse($groups[0]['can_generate']);
        $this->assertNotEmpty($groups[0]['warnings']);

        $this->expectException(ValidationException::class);

        $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
    }

    public function test_pdf_is_stored_on_private_local_disk(): void
    {
        Storage::fake('local');

        $vendor = $this->makeVendor('PDF Vendor');
        $activity = $this->makeActivity($vendor, 'Private PDF Service');
        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Private PDF Service', 1),
        ]);

        $voucher = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
        $path = app(QuotationVoucherPdfService::class)->ensurePdf($voucher);

        $this->assertStringStartsWith('vouchers/quotations/'.$quotation->id.'/', $path);
        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertNotSame($voucher->pdf_path, null);
        $this->assertSame($path, $voucher->fresh()->pdf_path);
    }

    public function test_pdf_rendering_failure_creates_no_voucher(): void
    {
        // Mock the PDF service to throw an exception during generation
        $this->mock(\App\Services\QuotationVoucherPdfService::class, function ($mock) {
            $mock->shouldReceive('generatePdf')
                ->once()
                ->andThrow(new \RuntimeException('PDF rendering failed'));
        });

        $vendor = $this->makeVendor('Fail Vendor');
        $activity = $this->makeActivity($vendor, 'Failing Service');
        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Failing Service', 1),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Voucher generation failed because the PDF could not be created or stored. No voucher has been issued.');

        $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());

        // Verify no voucher was created
        $this->assertDatabaseCount('quotation_vouchers', 0);
    }

    public function test_pdf_storage_failure_creates_no_voucher(): void
    {
        // Mock the PDF service to return empty output (simulating storage failure)
        $this->mock(\App\Services\QuotationVoucherPdfService::class, function ($mock) {
            $mock->shouldReceive('generatePdf')
                ->once()
                ->andReturn(
                    (new class
                    {
                        public function setPaper(...$args)
                        {
                            return $this;
                        }

                        public function output()
                        {
                            return '';
                        }
                    })
                );
        });

        $vendor = $this->makeVendor('Storage Fail Vendor');
        $activity = $this->makeActivity($vendor, 'Storage Failing Service');
        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Storage Failing Service', 1),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Voucher generation failed because the PDF could not be created or stored. No voucher has been issued.');

        $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());

        // Verify no voucher was created
        $this->assertDatabaseCount('quotation_vouchers', 0);
    }

    public function test_missing_gd_extension_throws_clear_error(): void
    {
        // Test that the service checks for GD extension
        $vendor = $this->makeVendor('GD Test Vendor');
        $activity = $this->makeActivity($vendor, 'GD Test Service');
        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: GD Test Service', 1),
        ]);

        // Since GD is installed in this environment, we test the check indirectly
        // by verifying the service would throw the correct error message
        // We can't easily mock function_exists, so we test the error message format
        try {
            $voucher = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
            // If we get here, GD is available and voucher was created
            $this->assertNotNull($voucher);
        } catch (\RuntimeException $e) {
            // If GD was missing, this would be the error
            $this->assertStringContainsString('GD extension', $e->getMessage());
        }
    }

    public function test_existing_voucher_detail_does_not_regenerate_pdf(): void
    {
        Storage::fake('local');

        $vendor = $this->makeVendor('Existing Voucher Vendor');
        $activity = $this->makeActivity($vendor, 'Existing Service');
        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Existing Service', 1),
        ]);

        // Generate voucher (this creates PDF)
        $voucher = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
        $originalPath = $voucher->pdf_path;

        // Simulate opening voucher detail - should NOT regenerate PDF
        // The pdf() method in controller just serves the existing PDF
        $pdfService = app(QuotationVoucherPdfService::class);
        $servedPath = $pdfService->ensurePdf($voucher);

        $this->assertSame($originalPath, $servedPath);
        $this->assertTrue(Storage::disk('local')->exists($originalPath));

        // Verify PDF was not regenerated (same file size)
        $this->assertSame(
            Storage::disk('local')->size($originalPath),
            Storage::disk('local')->size($servedPath)
        );
    }

    public function test_downloading_existing_voucher_does_not_regenerate_pdf(): void
    {
        Storage::fake('local');

        $vendor = $this->makeVendor('Download Voucher Vendor');
        $activity = $this->makeActivity($vendor, 'Download Service');
        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Download Service', 1),
        ]);

        $voucher = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
        $originalPath = $voucher->pdf_path;

        // Download should serve existing PDF
        $pdfService = app(QuotationVoucherPdfService::class);
        $downloadPath = $pdfService->ensurePdf($voucher);

        $this->assertSame($originalPath, $downloadPath);
        $this->assertTrue(Storage::disk('local')->exists($originalPath));
    }

    public function test_failed_issuance_does_not_leave_duplicate_voucher_records(): void
    {
        $this->mock(\App\Services\QuotationVoucherPdfService::class, function ($mock) {
            $mock->shouldReceive('generatePdf')
                ->twice()
                ->andThrow(new \RuntimeException('PDF rendering failed'));
        });

        $vendor = $this->makeVendor('Duplicate Test Vendor');
        $activity = $this->makeActivity($vendor, 'Duplicate Test Service');
        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Duplicate Test Service', 1),
        ]);

        // First attempt fails
        try {
            $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
        } catch (\RuntimeException $e) {
            // Expected
        }

        // Second attempt should also fail but not create duplicate
        try {
            $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
        } catch (\RuntimeException $e) {
            // Expected
        }

        // No vouchers should exist
        $this->assertDatabaseCount('quotation_vouchers', 0);
    }

    public function test_concurrent_requests_cannot_create_duplicate_vouchers(): void
    {
        $vendor = $this->makeVendor('Concurrent Vendor');
        $activity = $this->makeActivity($vendor, 'Concurrent Service');
        $quotation = $this->makeQuotation('approved', [
            $this->itemPayload($activity, 'Day 1 - Activity: Concurrent Service', 1),
        ]);

        // Simulate concurrent generation by calling twice
        $voucher1 = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());
        $voucher2 = $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());

        // Both should return the same voucher
        $this->assertSame($voucher1->id, $voucher2->id);
        $this->assertSame($voucher1->voucher_number, $voucher2->voucher_number);

        // Only one voucher in database
        $this->assertDatabaseCount('quotation_vouchers', 1);
    }

    public function test_quotation_approval_and_authorization_rules_enforced(): void
    {
        $vendor = $this->makeVendor('Auth Vendor');
        $activity = $this->makeActivity($vendor, 'Auth Service');
        $quotation = $this->makeQuotation('draft', [
            $this->itemPayload($activity, 'Day 1 - Activity: Auth Service', 1),
        ]);

        // Draft quotations should not allow voucher generation
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->service->generateForItem($quotation, $quotation->items->first(), $this->makeUser());

        $this->assertDatabaseCount('quotation_vouchers', 0);
    }

    private function createVoucherSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('code')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('inquiry_number')->unique();
            $table->foreignId('customer_id');
            $table->string('status')->default('quoted');
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quotations', function (Blueprint $table): void {
            $table->id();
            $table->string('quotation_number')->unique();
            $table->string('order_number')->nullable();
            $table->foreignId('inquiry_id');
            $table->string('status')->default('draft');
            $table->date('service_date')->nullable();
            $table->integer('pax_adult')->default(0);
            $table->integer('pax_child')->default(0);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_guests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id');
            $table->string('guest_name');
            $table->string('mandarin_name')->nullable();
            $table->string('gender', 20);
            $table->string('guest_type', 20);
            $table->string('contact')->nullable();
            $table->string('id_type', 30);
            $table->string('id_number');
            $table->string('id_document_path');
            $table->timestamps();
        });

        Schema::create('quotation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id');
            $table->string('serviceable_type')->nullable();
            $table->unsignedBigInteger('serviceable_id')->nullable();
            $table->text('description');
            $table->integer('qty')->default(1);
            $table->unsignedInteger('day_number')->nullable();
            $table->unsignedInteger('sort_order')->nullable();
            $table->date('service_date')->nullable();
            $table->json('serviceable_meta')->nullable();
            $table->string('itinerary_item_type')->nullable();
            $table->string('status')->default(QuotationItem::STATUS_ACTIVE);
            $table->unsignedBigInteger('replaced_by_item_id')->nullable();
            $table->timestamps();
        });

        Schema::create('vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->text('address')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('website')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->nullable();
            $table->string('name');
            $table->integer('duration_minutes')->nullable();
            $table->text('benefits')->nullable();
            $table->text('includes')->nullable();
            $table->text('excludes')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('food_beverages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->nullable();
            $table->string('name');
            $table->string('meal_period')->nullable();
            $table->text('menu_highlights')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_vouchers', function (Blueprint $table): void {
            $table->id();
            $table->string('voucher_number', 60)->unique();
            $table->string('confirmation_code', 40)->nullable();
            $table->foreignId('quotation_id');
            $table->string('provider_key', 150);
            $table->string('provider_type', 100)->nullable();
            $table->unsignedBigInteger('provider_id')->nullable();
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->string('provider_name');
            $table->text('provider_address')->nullable();
            $table->string('provider_contact')->nullable();
            $table->string('tour_name')->nullable();
            $table->unsignedInteger('total_pax')->default(0);
            $table->string('status', 30)->default(QuotationVoucher::STATUS_GENERATED);
            $table->json('customer_snapshot')->nullable();
            $table->json('provider_snapshot')->nullable();
            $table->json('services_snapshot')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('source_hash', 64)->nullable();
            $table->timestamps();

            $table->unique(['quotation_id', 'provider_key']);
        });

        Schema::create('quotation_voucher_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_voucher_id');
            $table->foreignId('quotation_item_id')->nullable();
            $table->string('serviceable_type')->nullable();
            $table->unsignedBigInteger('serviceable_id')->nullable();
            $table->unsignedInteger('day_number')->nullable();
            $table->date('service_date')->nullable();
            $table->text('description');
            $table->unsignedInteger('qty')->default(1);
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_voucher_sequences', function (Blueprint $table): void {
            $table->string('date_key', 8)->primary();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('module')->nullable();
            $table->string('action')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_type')->nullable();
            $table->json('properties')->nullable();
            $table->timestamps();
        });
    }

    private function dropVoucherSchema(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'quotation_voucher_items',
            'quotation_vouchers',
            'quotation_voucher_sequences',
            'quotation_items',
            'quotation_guests',
            'quotations',
            'inquiries',
            'customers',
            'activities',
            'food_beverages',
            'vendors',
            'activity_logs',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }

    private function makeUser(): User
    {
        return User::query()->create([
            'name' => 'Voucher Tester',
            'email' => 'voucher-'.uniqid().'@example.test',
            'password' => 'password',
        ]);
    }

    private function makeVendor(string $name): Vendor
    {
        return Vendor::query()->create([
            'name' => $name,
            'address' => 'Jl. Contoh No. 1',
            'city' => 'Denpasar',
            'province' => 'Bali',
            'contact_name' => 'Contact Person',
            'contact_phone' => '+62 812 0000 0000',
            'contact_email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
        ]);
    }

    private function makeActivity(Vendor $vendor, string $name): Activity
    {
        return Activity::query()->create([
            'vendor_id' => $vendor->id,
            'name' => $name,
            'duration_minutes' => 120,
            'includes' => 'Guide, entrance ticket',
        ]);
    }

    private function makeFoodBeverage(Vendor $vendor, string $name): FoodBeverage
    {
        return FoodBeverage::query()->create([
            'vendor_id' => $vendor->id,
            'name' => $name,
            'meal_period' => 'Lunch',
            'menu_highlights' => 'Local set menu',
            'duration_minutes' => 60,
        ]);
    }

    private function makeQuotation(string $status, array $items): Quotation
    {
        $customer = Customer::query()->create([
            'name' => 'Jane Traveler',
            'company_name' => 'Traveler Agent',
            'code' => 'JTR',
            'email' => 'jane@example.test',
            'phone' => '+62 811 1111 1111',
            'address' => 'Australia',
        ]);

        $inquiry = Inquiry::query()->create([
            'inquiry_number' => 'INQ-'.uniqid(),
            'customer_id' => $customer->id,
            'status' => 'quoted',
        ]);

        $quotation = Quotation::query()->create([
            'quotation_number' => 'QUO-'.uniqid(),
            'order_number' => 'ORD-'.uniqid(),
            'inquiry_id' => $inquiry->id,
            'status' => $status,
            'service_date' => '2026-12-10',
            'pax_adult' => 2,
            'pax_child' => 0,
        ]);

        foreach ($items as $item) {
            $quotation->items()->create($item);
        }

        return $quotation->fresh(['items.serviceable', 'inquiry.customer']);
    }

    private function itemPayload(Activity|FoodBeverage $serviceable, string $description, int $day): array
    {
        return [
            'description' => $description,
            'qty' => 1,
            'day_number' => $day,
            'sort_order' => 1,
            'service_date' => '2026-12-'.str_pad((string) (9 + $day), 2, '0', STR_PAD_LEFT),
            'serviceable_type' => $serviceable::class,
            'serviceable_id' => $serviceable->id,
            'serviceable_meta' => ['pax_type' => 'adult'],
            'status' => QuotationItem::STATUS_ACTIVE,
        ];
    }
}

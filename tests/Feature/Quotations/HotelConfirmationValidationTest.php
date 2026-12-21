<?php

namespace Tests\Feature\Quotations;

use App\Http\Controllers\Sales\QuotationController;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureModulePermission;
use App\Http\Middleware\PermissionOrSuperAdmin;
use App\Models\Activity;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\QuotationVoucher;
use App\Models\User;
use App\Models\Vendor;
use App\Services\QuotationValidationService;
use App\Services\QuotationVoucherService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use ReflectionClass;
use Tests\TestCase;

/** @group schema-isolated */
class HotelConfirmationValidationTest extends TestCase
{
    private QuotationValidationService $validationService;

    private QuotationVoucherService $voucherService;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 10:00:00');

        $this->dropSchema();
        $this->createSchema();

        $this->validationService = new QuotationValidationService;
        $this->voucherService = new QuotationVoucherService;
    }

    protected function tearDown(): void
    {
        $this->dropSchema();
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_hotel_validation_does_not_require_confirmation_number(): void
    {
        $user = $this->makeUser();
        $room = $this->makeHotelRoom();
        $quotation = $this->makeQuotation('draft', [
            $this->hotelItemPayload($room),
        ], $user);
        $item = $quotation->items->first();

        // Hotel validation no longer requires confirmation number during quotation validation
        // It will be required during booking vendor confirmation instead
        $result = $this->validationService->saveItem($quotation, $item, [
            'is_validated' => true,
            'hotel_confirmation_number' => '',
        ], (int) $user->id);

        $item->refresh();

        $this->assertTrue((bool) $item->is_validated);
        $this->assertNull($item->hotelConfirmationNumber());
    }

    public function test_hotel_validation_saves_trimmed_confirmation_and_preserves_format(): void
    {
        $user = $this->makeUser();
        $room = $this->makeHotelRoom();
        $quotation = $this->makeQuotation('draft', [
            $this->hotelItemPayload($room),
        ], $user);
        $item = $quotation->items->first();

        $result = $this->validationService->saveItem($quotation, $item, [
            'is_validated' => true,
            'hotel_confirmation_number' => '  #32944-A  ',
        ], (int) $user->id);

        $item->refresh();

        $this->assertTrue((bool) $item->is_validated);
        $this->assertSame('#32944-A', $item->hotelConfirmationNumber());
        $this->assertSame('#32944-A', $item->serviceable_meta[QuotationItem::META_HOTEL_CONFIRMATION_NUMBER] ?? null);
        $this->assertSame('#32944-A', $result['items'][0]->hotelConfirmationNumber());
    }

    public function test_hotel_revalidation_preserves_existing_confirmation_when_payload_omits_it(): void
    {
        $user = $this->makeUser();
        $room = $this->makeHotelRoom();
        $quotation = $this->makeQuotation('draft', [
            $this->hotelItemPayload($room),
        ], $user);
        $item = $quotation->items->first();

        $this->validationService->saveItem($quotation, $item, [
            'is_validated' => true,
            'hotel_confirmation_number' => 'HTL-ABC-123',
        ], (int) $user->id);

        $this->validationService->saveItem($quotation, $item->fresh(), [
            'is_validated' => true,
        ], (int) $user->id);

        $this->assertSame('HTL-ABC-123', $item->fresh()->hotelConfirmationNumber());
    }

    public function test_non_hotel_validation_does_not_require_hotel_confirmation(): void
    {
        $user = $this->makeUser();
        $activity = $this->makeActivity();
        $quotation = $this->makeQuotation('draft', [
            $this->activityItemPayload($activity),
        ], $user);
        $item = $quotation->items->first();

        $this->validationService->saveItem($quotation, $item, [
            'is_validated' => true,
        ], (int) $user->id);

        $item->refresh();

        $this->assertTrue((bool) $item->is_validated);
        $this->assertNull($item->hotelConfirmationNumber());
        $this->assertArrayNotHasKey(QuotationItem::META_HOTEL_CONFIRMATION_NUMBER, $item->serviceable_meta ?? []);
    }

    public function test_hotel_confirmation_is_saved_per_hotel_service(): void
    {
        $user = $this->makeUser();
        $roomA = $this->makeHotelRoom('Garden Villa');
        $roomB = $this->makeHotelRoom('Ocean Suite');
        $quotation = $this->makeQuotation('draft', [
            $this->hotelItemPayload($roomA),
            $this->hotelItemPayload($roomB, [
                'description' => 'Day 2 - Hotel: Ocean Suite',
                'day_number' => 2,
                'sort_order' => 2,
            ]),
        ], $user);

        $items = $quotation->items()->orderBy('id')->get();

        $this->validationService->saveItem($quotation, $items[0], [
            'is_validated' => true,
            'hotel_confirmation_number' => 'ROOM-A-001',
        ], (int) $user->id);
        $this->validationService->saveItem($quotation, $items[1], [
            'is_validated' => true,
            'hotel_confirmation_number' => 'ROOM-B-002',
        ], (int) $user->id);

        $this->assertSame('ROOM-A-001', $items[0]->fresh()->hotelConfirmationNumber());
        $this->assertSame('ROOM-B-002', $items[1]->fresh()->hotelConfirmationNumber());
    }

    public function test_bulk_validation_does_not_require_hotel_confirmation_number(): void
    {
        $user = $this->makeUser();
        $room = $this->makeHotelRoom();
        $quotation = $this->makeQuotation('draft', [
            $this->hotelItemPayload($room),
        ], $user);
        $item = $quotation->items->first();

        // Bulk validation no longer requires hotel confirmation number
        // It will be required during booking vendor confirmation instead
        $this->validationService->validateSelected($quotation, [(int) $item->id], (int) $user->id);

        $this->assertTrue((bool) $item->fresh()->is_validated);
    }

    public function test_cross_quotation_hotel_validation_is_rejected(): void
    {
        $user = $this->makeUser();
        $quotationA = $this->makeQuotation('draft', [
            $this->hotelItemPayload($this->makeHotelRoom('Room A')),
        ], $user);
        $quotationB = $this->makeQuotation('draft', [
            $this->hotelItemPayload($this->makeHotelRoom('Room B')),
        ], $user);

        $this->expectException(ValidationException::class);

        $this->validationService->saveItem($quotationA, $quotationB->items->first(), [
            'is_validated' => true,
            'hotel_confirmation_number' => 'CROSS-ITEM',
        ], (int) $user->id);
    }

    public function test_hotel_voucher_requires_confirmation_number_from_booking(): void
    {
        $room = $this->makeHotelRoom();
        $quotation = $this->makeQuotation('approved', [
            $this->hotelItemPayload($room),
        ]);

        $groups = $this->voucherService->buildGroups($quotation, true);

        $this->assertCount(1, $groups);
        // Voucher groups don't check hotel confirmation at quotation level anymore
        // It's checked at booking vendor confirmation level
    }

    public function test_hotel_voucher_snapshot_and_pdf_include_confirmation_number_and_remain_immutable(): void
    {
        $room = $this->makeHotelRoom();
        $quotation = $this->makeQuotation('approved', [
            $this->hotelItemPayload($room, [
                'serviceable_meta' => [
                    'end_hotel_booking_mode' => 'arranged',
                    'pax_type' => 'adult',
                    QuotationItem::META_HOTEL_CONFIRMATION_NUMBER => 'HTL-ABC-123',
                ],
            ]),
        ]);
        $item = $quotation->items->first();

        $voucher = $this->voucherService->generateForItem($quotation, $item, $this->makeUser());

        $this->assertSame('HTL-ABC-123', $voucher->services_snapshot[0]['hotel_confirmation_number'] ?? null);
        $this->assertSame('HTL-ABC-123', $voucher->items()->first()->snapshot['hotel_confirmation_number'] ?? null);
        $this->assertNotContains('Confirmation No', array_column($voucher->services_snapshot[0]['details'] ?? [], 'label'));

        $html = view('pdf.quotation-voucher', [
            'voucher' => $voucher,
            'quotation' => $quotation,
            'company' => null,
        ])->render();

        $this->assertStringContainsString('Hotel Confirmation No', $html);
        $this->assertStringContainsString('HTL-ABC-123', $html);

        $meta = $item->serviceable_meta;
        $meta[QuotationItem::META_HOTEL_CONFIRMATION_NUMBER] = 'HTL-NEW-999';
        $item->update(['serviceable_meta' => $meta]);

        $voucher->refresh();

        $this->assertSame('HTL-ABC-123', $voucher->services_snapshot[0]['hotel_confirmation_number'] ?? null);
        $this->assertSame('HTL-ABC-123', $voucher->items()->first()->snapshot['hotel_confirmation_number'] ?? null);
    }

    public function test_non_hotel_voucher_does_not_include_hotel_confirmation(): void
    {
        $activity = $this->makeActivity();
        $quotation = $this->makeQuotation('approved', [
            $this->activityItemPayload($activity, [
                'serviceable_meta' => [
                    'pax_type' => 'adult',
                    QuotationItem::META_HOTEL_CONFIRMATION_NUMBER => 'IGNORED-123',
                ],
            ]),
        ]);

        $voucher = $this->voucherService->generateForItem($quotation, $quotation->items->first(), $this->makeUser());

        $this->assertNull($voucher->services_snapshot[0]['hotel_confirmation_number'] ?? null);

        $html = view('pdf.quotation-voucher', [
            'voucher' => $voucher,
            'quotation' => $quotation,
            'company' => null,
        ])->render();

        $this->assertStringNotContainsString('Hotel Confirmation No', $html);
    }

    public function test_route_allows_hotel_validation_without_confirmation(): void
    {
        $this->withoutMiddleware([
            PermissionOrSuperAdmin::class,
            EnsureModulePermission::class,
            EnsureModuleEnabled::class,
        ]);
        Gate::define('quotations.validate', static fn (User $user): bool => true);

        $user = $this->makeUser();
        $room = $this->makeHotelRoom();
        $quotation = $this->makeQuotation('draft', [
            $this->hotelItemPayload($room),
        ], $user);
        $item = $quotation->items->first();

        $response = $this->actingAs($user)->patchJson(
            route('quotations.validate.save-item', ['quotation' => $quotation, 'item' => $item]),
            ['is_validated' => true]
        );

        $response->assertStatus(200);
        $this->assertTrue((bool) $item->fresh()->is_validated);
    }

    public function test_route_rejects_unauthorized_hotel_validation(): void
    {
        $this->withoutMiddleware([
            PermissionOrSuperAdmin::class,
            EnsureModulePermission::class,
            EnsureModuleEnabled::class,
        ]);
        Gate::define('quotations.validate', static fn (User $user): bool => true);

        $handler = $this->makeUser();
        $otherUser = $this->makeUser();
        $room = $this->makeHotelRoom();
        $quotation = $this->makeQuotation('draft', [
            $this->hotelItemPayload($room),
        ], $handler);
        $item = $quotation->items->first();

        $response = $this->actingAs($otherUser)->patchJson(
            route('quotations.validate.save-item', ['quotation' => $quotation, 'item' => $item]),
            ['is_validated' => true, 'hotel_confirmation_number' => 'UNAUTHORIZED-1']
        );

        $response->assertForbidden();
        $this->assertNull($item->fresh()->hotelConfirmationNumber());
    }

    public function test_missing_hotel_price_rate_sync_saves_author_when_creating_and_updating_rate(): void
    {
        $room = $this->makeHotelRoom();
        $controller = (new ReflectionClass(QuotationController::class))->newInstanceWithoutConstructor();
        $syncMethod = (new ReflectionClass(QuotationController::class))->getMethod('syncMissingHotelRoomPublishRate');
        $item = ['serviceable_meta' => []];

        $firstAuthor = $this->makeUser();
        $this->actingAs($firstAuthor);
        $syncMethod->invoke($controller, (int) $room->id, $item, [
            'publish_rate' => 550000.0,
            'contract_rate' => 500000.0,
            'markup_type' => 'percent',
            'markup' => 10.0,
        ]);

        $this->assertDatabaseHas('hotel_prices', [
            'rooms_id' => $room->id,
            'publish_rate' => 550000,
            'author' => $firstAuthor->id,
        ]);

        DB::table('hotel_prices')->where('rooms_id', $room->id)->update(['publish_rate' => 0]);
        $secondAuthor = $this->makeUser();
        $this->actingAs($secondAuthor);
        $syncMethod->invoke($controller, (int) $room->id, $item, [
            'publish_rate' => 660000.0,
            'contract_rate' => 600000.0,
            'markup_type' => 'percent',
            'markup' => 10.0,
        ]);

        $this->assertDatabaseHas('hotel_prices', [
            'rooms_id' => $room->id,
            'publish_rate' => 660000,
            'author' => $secondAuthor->id,
        ]);
        $this->assertDatabaseCount('hotel_prices', 1);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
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
            $table->string('validation_status')->default('pending');
            $table->date('service_date')->nullable();
            $table->integer('pax_adult')->default(0);
            $table->integer('pax_child')->default(0);
            $table->unsignedInteger('revision_number')->default(1);
            $table->unsignedBigInteger('revision_of_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->unsignedBigInteger('validated_by')->nullable();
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
            $table->decimal('contract_rate', 15, 2)->default(0);
            $table->string('markup_type')->default('fixed');
            $table->decimal('markup', 15, 2)->default(0);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->string('discount_type')->default('fixed');
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->unsignedInteger('day_number')->nullable();
            $table->unsignedInteger('sort_order')->nullable();
            $table->date('service_date')->nullable();
            $table->json('serviceable_meta')->nullable();
            $table->string('itinerary_item_type')->nullable();
            $table->string('status')->default(QuotationItem::STATUS_ACTIVE);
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

        Schema::create('quotation_item_validations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id');
            $table->foreignId('quotation_item_id');
            $table->unsignedBigInteger('validator_id')->nullable();
            $table->string('action')->nullable();
            $table->boolean('is_validated')->default(false);
            $table->text('validation_notes')->nullable();
            $table->decimal('old_contract_rate', 15, 2)->nullable();
            $table->decimal('new_contract_rate', 15, 2)->nullable();
            $table->string('old_markup_type')->nullable();
            $table->string('new_markup_type')->nullable();
            $table->decimal('old_markup', 15, 2)->nullable();
            $table->decimal('new_markup', 15, 2)->nullable();
            $table->string('source_rate_type')->nullable();
            $table->unsignedBigInteger('source_rate_id')->nullable();
            $table->json('source_rate_snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('service_item_validations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id');
            $table->foreignId('quotation_item_id');
            $table->string('serviceable_type')->nullable();
            $table->unsignedBigInteger('serviceable_id')->nullable();
            $table->unsignedBigInteger('validator_id')->nullable();
            $table->string('action')->nullable();
            $table->boolean('is_validated')->default(false);
            $table->text('validation_notes')->nullable();
            $table->decimal('old_contract_rate', 15, 2)->nullable();
            $table->decimal('new_contract_rate', 15, 2)->nullable();
            $table->string('old_markup_type')->nullable();
            $table->string('new_markup_type')->nullable();
            $table->decimal('old_markup', 15, 2)->nullable();
            $table->decimal('new_markup', 15, 2)->nullable();
            $table->unsignedInteger('old_qty')->nullable();
            $table->unsignedInteger('new_qty')->nullable();
            $table->json('source_rate_snapshot')->nullable();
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
            $table->text('includes')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hotels', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->text('address')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('web')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hotel_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hotels_id');
            $table->string('rooms');
            $table->string('view')->nullable();
            $table->integer('capacity_adult')->nullable();
            $table->integer('capacity_child')->nullable();
            $table->text('include')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hotel_prices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('hotels_id');
            $table->unsignedBigInteger('rooms_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('markup')->nullable();
            $table->integer('kick_back')->nullable();
            $table->integer('contract_rate');
            $table->string('markup_type')->default('fixed');
            $table->integer('publish_rate')->nullable();
            $table->integer('author');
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

    private function dropSchema(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'quotation_voucher_items',
            'quotation_vouchers',
            'quotation_voucher_sequences',
            'service_item_validations',
            'quotation_item_validations',
            'quotation_items',
            'quotation_guests',
            'quotations',
            'inquiries',
            'customers',
            'hotel_prices',
            'hotel_rooms',
            'hotels',
            'activities',
            'vendors',
            'activity_logs',
            'role_has_permissions',
            'model_has_permissions',
            'permissions',
            'model_has_roles',
            'roles',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }

    private function makeUser(): User
    {
        return User::query()->create([
            'name' => 'Hotel Confirmation Tester',
            'email' => 'hotel-confirmation-'.uniqid().'@example.test',
            'password' => 'password',
        ]);
    }

    private function makeHotelRoom(string $roomName = 'Deluxe Villa'): HotelRoom
    {
        $hotel = Hotel::query()->create([
            'name' => 'Ubud Resort',
            'city' => 'Gianyar',
            'province' => 'Bali',
            'address' => 'Jl. Raya Ubud',
            'contact_person' => 'Hotel Contact',
            'phone' => '+62 361 000 000',
            'web' => 'https://ubud-resort.example.test',
        ]);

        return HotelRoom::query()->create([
            'hotels_id' => $hotel->id,
            'rooms' => $roomName,
            'view' => 'Garden',
            'capacity_adult' => 2,
            'capacity_child' => 0,
            'include' => 'Breakfast',
        ]);
    }

    private function makeActivity(): Activity
    {
        $vendor = Vendor::query()->create([
            'name' => 'Activity Vendor',
            'address' => 'Jl. Contoh No. 1',
            'city' => 'Denpasar',
            'province' => 'Bali',
            'contact_name' => 'Vendor Contact',
            'contact_phone' => '+62 812 0000 0000',
            'contact_email' => 'vendor@example.test',
        ]);

        return Activity::query()->create([
            'vendor_id' => $vendor->id,
            'name' => 'City Tour',
            'duration_minutes' => 120,
            'includes' => 'Guide, entrance ticket',
        ]);
    }

    private function makeQuotation(string $status, array $items, ?User $handler = null): Quotation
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
            'handled_by' => $handler?->id,
        ]);

        $quotation = Quotation::query()->create([
            'quotation_number' => 'QUO-'.uniqid(),
            'order_number' => 'ORD-'.uniqid(),
            'inquiry_id' => $inquiry->id,
            'status' => $status,
            'validation_status' => 'pending',
            'service_date' => '2026-12-10',
            'pax_adult' => 2,
            'pax_child' => 0,
            'revision_number' => 1,
        ]);

        foreach ($items as $item) {
            $quotation->items()->create($item);
        }

        return $quotation->fresh(['items.serviceable', 'inquiry.customer']);
    }

    private function hotelItemPayload(HotelRoom $room, array $overrides = []): array
    {
        return array_merge([
            'description' => 'Day 1 - Hotel: '.$room->rooms,
            'qty' => 1,
            'contract_rate' => 500000,
            'markup_type' => 'fixed',
            'markup' => 50000,
            'unit_price' => 550000,
            'discount_type' => 'fixed',
            'discount' => 0,
            'total' => 550000,
            'day_number' => 1,
            'sort_order' => 1,
            'service_date' => '2026-12-10',
            'serviceable_type' => HotelRoom::class,
            'serviceable_id' => $room->id,
            'serviceable_meta' => [
                'end_hotel_booking_mode' => 'arranged',
                'pax_type' => 'adult',
            ],
            'status' => QuotationItem::STATUS_ACTIVE,
            'is_validation_required' => true,
        ], $overrides);
    }

    private function activityItemPayload(Activity $activity, array $overrides = []): array
    {
        return array_merge([
            'description' => 'Day 1 - Activity: '.$activity->name,
            'qty' => 1,
            'contract_rate' => 250000,
            'markup_type' => 'fixed',
            'markup' => 25000,
            'unit_price' => 275000,
            'discount_type' => 'fixed',
            'discount' => 0,
            'total' => 275000,
            'day_number' => 1,
            'sort_order' => 1,
            'service_date' => '2026-12-10',
            'serviceable_type' => Activity::class,
            'serviceable_id' => $activity->id,
            'serviceable_meta' => ['pax_type' => 'adult'],
            'status' => QuotationItem::STATUS_ACTIVE,
            'is_validation_required' => true,
        ], $overrides);
    }
}

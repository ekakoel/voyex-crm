<?php

namespace Tests\Feature\Quotations\Concerns;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\QuotationGuest;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

trait CreatesQuotationGuestSchema
{
    protected function createQuotationGuestSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });

        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });

        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_enabled')->default(true);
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
            $table->string('country')->nullable();
            $table->string('customer_type')->nullable();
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
            $table->unsignedBigInteger('itinerary_id')->nullable();
            $table->string('status')->default('draft');
            $table->string('validation_status')->nullable();
            $table->date('validity_date')->nullable();
            $table->date('service_date')->nullable();
            $table->integer('pax_adult')->default(0);
            $table->integer('pax_child')->default(0);
            $table->decimal('sub_total', 15, 2)->default(0);
            $table->string('discount_type')->nullable();
            $table->decimal('discount_value', 15, 2)->default(0);
            $table->decimal('final_amount', 15, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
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
            $table->string('code')->nullable();
            $table->string('region')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('web')->nullable();
            $table->string('status')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hotel_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hotels_id');
            $table->string('rooms')->nullable();
            $table->text('view')->nullable();
            $table->integer('capacity_adult')->nullable();
            $table->text('include')->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id');
            $table->string('serviceable_type')->nullable();
            $table->unsignedBigInteger('serviceable_id')->nullable();
            $table->text('description');
            $table->integer('qty')->default(1);
            $table->decimal('contract_rate', 15, 2)->nullable();
            $table->string('markup_type')->nullable();
            $table->decimal('markup', 15, 2)->nullable();
            $table->decimal('unit_price', 15, 2)->nullable();
            $table->string('discount_type')->nullable();
            $table->decimal('discount', 15, 2)->nullable();
            $table->unsignedInteger('day_number')->nullable();
            $table->unsignedInteger('sort_order')->nullable();
            $table->date('service_date')->nullable();
            $table->json('serviceable_meta')->nullable();
            $table->string('itinerary_item_type')->nullable();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('replaced_by_item_id')->nullable();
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
            $table->string('status', 30)->default('generated');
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

    protected function dropQuotationGuestSchema(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'activity_logs',
            'quotation_voucher_sequences',
            'quotation_voucher_items',
            'quotation_vouchers',
            'quotation_items',
            'hotel_rooms',
            'hotels',
            'activities',
            'vendors',
            'quotation_guests',
            'quotations',
            'inquiries',
            'customers',
            'modules',
            'role_has_permissions',
            'model_has_roles',
            'model_has_permissions',
            'roles',
            'permissions',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }

    protected function makeGuestUser(): User
    {
        return User::query()->create([
            'name' => 'Guest Tester',
            'email' => 'guest-'.uniqid().'@example.test',
            'password' => 'password',
        ]);
    }

    protected function makeAuthorizedGuestUser(): User
    {
        $user = $this->makeGuestUser();
        $permission = Permission::findOrCreate('module.quotations.update', 'web');
        $user->givePermissionTo($permission);

        return $user;
    }

    protected function makeGuestQuotation(?User $handler = null, array $overrides = []): Quotation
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

        $quotation = Quotation::query()->create(array_merge([
            'quotation_number' => 'QUO-'.uniqid(),
            'order_number' => 'ORD-'.uniqid(),
            'inquiry_id' => $inquiry->id,
            'status' => 'draft',
            'service_date' => '2026-12-10',
            'pax_adult' => 2,
            'pax_child' => 0,
        ], $overrides));

        if ($handler !== null) {
            DB::table('quotations')->where('id', $quotation->id)->update([
                'created_by' => $handler->id,
            ]);
            $quotation->refresh();
        }

        return $quotation;
    }

    protected function makeQuotationGuest(Quotation $quotation, array $overrides = []): QuotationGuest
    {
        return $quotation->guests()->create(array_merge([
            'guest_name' => 'John Smith',
            'mandarin_name' => '约翰·史密斯',
            'gender' => QuotationGuest::GENDER_MALE,
            'guest_type' => QuotationGuest::GUEST_TYPE_ADULT,
            'contact' => '+62 812 3456 7890',
            'id_type' => QuotationGuest::ID_TYPE_PASSPORT,
            'id_number' => 'A12345678',
            'id_document_path' => 'quotation-guests/'.$quotation->id.'/passport.jpg',
        ], $overrides));
    }
}

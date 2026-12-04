<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quotation_vouchers')) {
            Schema::create('quotation_vouchers', function (Blueprint $table): void {
                $table->id();
                $table->string('voucher_number', 60)->unique();
                $table->string('confirmation_code', 40)->nullable();
                $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
                $table->string('provider_key', 150);
                $table->string('provider_type', 100)->nullable();
                $table->unsignedBigInteger('provider_id')->nullable();
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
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
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('pdf_path')->nullable();
                $table->string('source_hash', 64)->nullable();
                $table->timestamps();

                $table->unique(['quotation_id', 'provider_key']);
                $table->index(['quotation_id', 'status']);
            });
        }

        if (! Schema::hasTable('quotation_voucher_items')) {
            Schema::create('quotation_voucher_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('quotation_voucher_id')->constrained('quotation_vouchers')->cascadeOnDelete();
                $table->foreignId('quotation_item_id')->nullable()->constrained('quotation_items')->nullOnDelete();
                $table->nullableMorphs('serviceable');
                $table->unsignedInteger('day_number')->nullable();
                $table->date('service_date')->nullable();
                $table->text('description');
                $table->unsignedInteger('qty')->default(1);
                $table->json('snapshot')->nullable();
                $table->timestamps();

                $table->unique(['quotation_voucher_id', 'quotation_item_id'], 'quotation_voucher_items_voucher_item_unique');
            });
        }

        if (! Schema::hasTable('quotation_voucher_sequences')) {
            Schema::create('quotation_voucher_sequences', function (Blueprint $table): void {
                $table->string('date_key', 8)->primary();
                $table->unsignedBigInteger('last_number')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_voucher_items');
        Schema::dropIfExists('quotation_vouchers');
        Schema::dropIfExists('quotation_voucher_sequences');
    }
};

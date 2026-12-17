<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoices', 'credit_applied_amount')) {
                $table->decimal('credit_applied_amount', 15, 2)->default(0)->after('paid_amount');
            }
        });

        Schema::create('invoice_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_number');
            $table->date('due_date');
            $table->decimal('amount_idr', 15, 2);
            $table->decimal('paid_amount_idr', 15, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['invoice_id', 'installment_number']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_installments');
        Schema::table('invoices', function (Blueprint $table): void {
            if (Schema::hasColumn('invoices', 'credit_applied_amount')) {
                $table->dropColumn('credit_applied_amount');
            }
        });
    }
};

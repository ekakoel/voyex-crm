<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_item_voucher_histories')) {
            return;
        }

        Schema::create('booking_item_voucher_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('booking_item_voucher_id')->nullable();
            $table->string('voucher_number');
            $table->unsignedInteger('revision_number')->default(1);
            $table->string('status', 40);
            $table->json('voucher_snapshot');
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at');
            $table->timestamps();
            $table->index(['booking_item_id', 'archived_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_item_voucher_histories');
    }
};

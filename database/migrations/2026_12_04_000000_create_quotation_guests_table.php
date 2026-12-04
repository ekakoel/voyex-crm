<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('quotation_guests')) {
            return;
        }

        Schema::create('quotation_guests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->string('guest_name');
            $table->string('mandarin_name')->nullable();
            $table->string('gender', 20);
            $table->string('guest_type', 20);
            $table->string('contact')->nullable();
            $table->string('id_type', 30);
            $table->string('id_number');
            $table->string('id_document_path');
            $table->timestamps();

            $table->index(['quotation_id', 'guest_type'], 'quotation_guests_quotation_guest_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_guests');
    }
};

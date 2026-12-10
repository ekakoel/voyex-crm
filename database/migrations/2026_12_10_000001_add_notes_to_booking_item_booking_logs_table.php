<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('booking_item_booking_logs')) {
            return;
        }

        if (! Schema::hasColumn('booking_item_booking_logs', 'notes')) {
            Schema::table('booking_item_booking_logs', function (Blueprint $table): void {
                $table->text('notes')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('booking_item_booking_logs')
            && Schema::hasColumn('booking_item_booking_logs', 'notes')) {
            Schema::table('booking_item_booking_logs', function (Blueprint $table): void {
                $table->dropColumn('notes');
            });
        }
    }
};

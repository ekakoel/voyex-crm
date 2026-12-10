<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('booking_items')) {
            return;
        }

        if (Schema::hasColumn('booking_items', 'vendor_confirmed_by')) {
            Schema::table('booking_items', function (Blueprint $table): void {
                $table->dropForeign(['vendor_confirmed_by']);
            });
        }

        $columns = array_values(array_filter([
            'vendor_confirmation_status',
            'vendor_confirmed_at',
            'vendor_confirmed_by',
            'vendor_unavailable_reason',
        ], fn (string $column): bool => Schema::hasColumn('booking_items', $column)));

        if ($columns !== []) {
            Schema::table('booking_items', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('booking_items')) {
            return;
        }

        Schema::table('booking_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('booking_items', 'vendor_confirmation_status')) {
                $table->string('vendor_confirmation_status', 30)->default('pending_vendor');
            }
            if (! Schema::hasColumn('booking_items', 'vendor_confirmed_at')) {
                $table->timestamp('vendor_confirmed_at')->nullable();
            }
            if (! Schema::hasColumn('booking_items', 'vendor_confirmed_by')) {
                $table->foreignId('vendor_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('booking_items', 'vendor_unavailable_reason')) {
                $table->text('vendor_unavailable_reason')->nullable();
            }
        });
    }
};

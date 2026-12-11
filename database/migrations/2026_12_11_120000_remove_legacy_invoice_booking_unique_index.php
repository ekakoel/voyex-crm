<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the legacy one-invoice-per-booking constraint.
     *
     * The invoice lifecycle stores multiple invoice types for one booking.
     */
    public function up(): void
    {
        if (! Schema::hasTable('invoices') || DB::getDriverName() !== 'mysql') {
            return;
        }

        // Create a replacement index FIRST. InnoDB will not drop the old
        // booking_id index while it is the only index supporting its FK.
        $hasBookingTypeIndex = collect(DB::select('SHOW INDEX FROM `invoices`'))
            ->contains(fn ($index) => (string) $index->Key_name === 'invoices_booking_invoice_type_index');

        if (! $hasBookingTypeIndex) {
            Schema::table('invoices', function ($table): void {
                $table->index(
                    ['booking_id', 'invoice_type'],
                    'invoices_booking_invoice_type_index'
                );
            });
        }

        $indexes = collect(DB::select('SHOW INDEX FROM `invoices`'))
            ->groupBy(fn ($index) => (string) $index->Key_name);

        foreach ($indexes as $name => $rows) {
            $orderedColumns = $rows
                ->sortBy(fn ($row) => (int) $row->Seq_in_index)
                ->pluck('Column_name')
                ->values()
                ->all();

            $isUnique = (int) $rows->first()->Non_unique === 0;

            // Remove only the legacy single-column UNIQUE booking_id index.
            // Keep invoice_number uniqueness and all unrelated indexes intact.
            if ($isUnique && $orderedColumns === ['booking_id']) {
                $safeName = str_replace('`', '``', (string) $name);
                DB::statement('ALTER TABLE `invoices` DROP INDEX `'.$safeName.'`');
            }
        }
    }

    /**
     * Do not restore the obsolete unique constraint on rollback.
     */
    public function down(): void
    {
        // Intentionally irreversible: multiple invoice types per booking are
        // part of the current billing data model.
    }
};

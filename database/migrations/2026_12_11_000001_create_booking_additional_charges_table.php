<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_additional_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->unsignedBigInteger('quotation_item_id')->nullable()->unique();
            $table->string('description');
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->string('currency_code', 8)->default('IDR');
            $table->string('status', 20)->default('included');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });

        if (Schema::hasColumn('quotation_items', 'itinerary_item_type')) {
            $legacyItems = DB::table('booking_items')
                ->join('quotation_items', 'quotation_items.id', '=', 'booking_items.quotation_item_id')
                ->join('bookings', 'bookings.id', '=', 'booking_items.booking_id')
                ->where('quotation_items.itinerary_item_type', 'manual')
                ->select([
                    'booking_items.id as booking_item_id',
                    'booking_items.booking_id',
                    'booking_items.quotation_item_id',
                    'booking_items.description',
                    'booking_items.qty',
                    'booking_items.unit_price',
                    'booking_items.total',
                    'bookings.quotation_id',
                ])
                ->get();

            foreach ($legacyItems as $item) {
                $currencyCode = strtoupper((string) DB::table('quotations')->where('id', $item->quotation_id)->value('currency_code'));
                DB::table('booking_additional_charges')->insertOrIgnore([
                    'booking_id' => $item->booking_id,
                    'quotation_item_id' => $item->quotation_item_id,
                    'description' => $item->description,
                    'qty' => max(1, (int) $item->qty),
                    'unit_price' => max(0, (float) $item->unit_price),
                    'total' => max(0, (float) $item->total),
                    'currency_code' => $currencyCode !== '' ? $currencyCode : 'IDR',
                    'status' => 'included',
                    'metadata' => json_encode([
                        'source' => 'legacy_booking_item',
                        'legacy_booking_item_id' => (int) $item->booking_item_id,
                        'legacy_booking_item_status' => (string) DB::table('booking_items')->where('id', $item->booking_item_id)->value('status'),
                        'legacy_cancelled_at' => DB::table('booking_items')->where('id', $item->booking_item_id)->value('cancelled_at'),
                        'amount_storage_currency' => 'IDR',
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('booking_items')
                ->whereIn('quotation_item_id', DB::table('quotation_items')->select('id')->where('itinerary_item_type', 'manual'))
                ->whereNotIn('status', ['cancelled', 'used', 'not_used'])
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => DB::raw('COALESCE(cancelled_at, CURRENT_TIMESTAMP)'),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('booking_additional_charges') && Schema::hasTable('booking_items')) {
            foreach (DB::table('booking_additional_charges')->get(['metadata']) as $charge) {
                $metadata = json_decode((string) ($charge->metadata ?? ''), true) ?: [];
                $legacyItemId = (int) ($metadata['legacy_booking_item_id'] ?? 0);
                if (($metadata['source'] ?? null) !== 'legacy_booking_item' || $legacyItemId <= 0) {
                    continue;
                }

                DB::table('booking_items')
                    ->where('id', $legacyItemId)
                    ->update([
                        'status' => $metadata['legacy_booking_item_status'] ?? 'active',
                        'cancelled_at' => $metadata['legacy_cancelled_at'] ?? null,
                    ]);
            }
        }

        Schema::dropIfExists('booking_additional_charges');
    }
};

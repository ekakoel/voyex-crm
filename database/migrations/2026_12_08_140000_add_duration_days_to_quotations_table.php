<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('quotations', 'duration_days')) {
            Schema::table('quotations', function (Blueprint $table): void {
                $table->unsignedInteger('duration_days')->default(1)->after('service_date');
            });
        }

        DB::table('quotations')
            ->select(['id', 'itinerary_id'])
            ->orderBy('id')
            ->chunkById(300, function ($quotations): void {
                $quotationIds = $quotations->pluck('id')->all();
                $itineraryIds = $quotations->pluck('itinerary_id')->filter()->unique()->values()->all();

                $itineraryDays = Schema::hasTable('itineraries') && $itineraryIds !== []
                    ? DB::table('itineraries')->whereIn('id', $itineraryIds)->pluck('duration_days', 'id')
                    : collect();

                $itemDays = Schema::hasTable('quotation_items')
                    ? DB::table('quotation_items')
                        ->whereIn('quotation_id', $quotationIds)
                        ->select('quotation_id')
                        ->selectRaw('MAX(day_number) as max_day')
                        ->groupBy('quotation_id')
                        ->pluck('max_day', 'quotation_id')
                    : collect();

                foreach ($quotations as $quotation) {
                    $durationDays = max(
                        1,
                        (int) ($itineraryDays[$quotation->itinerary_id] ?? 1),
                        (int) ($itemDays[$quotation->id] ?? 1)
                    );

                    DB::table('quotations')
                        ->where('id', $quotation->id)
                        ->update(['duration_days' => $durationDays]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('quotations', 'duration_days')) {
            Schema::table('quotations', function (Blueprint $table): void {
                $table->dropColumn('duration_days');
            });
        }
    }
};

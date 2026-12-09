<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table): void {
            $table->string('currency_code', 3)->default('IDR')->after('final_amount');
            $table->string('currency_symbol', 10)->default('Rp')->after('currency_code');
            $table->decimal('exchange_rate_to_idr', 20, 8)->default(1)->after('currency_symbol');
            $table->decimal('reference_rate_to_idr', 20, 8)->default(1)->after('exchange_rate_to_idr');
            $table->string('exchange_rate_source', 30)->default('legacy')->after('reference_rate_to_idr');
            $table->timestamp('exchange_rate_set_at')->nullable()->after('exchange_rate_source');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table): void {
            $table->dropColumn([
                'currency_code',
                'currency_symbol',
                'exchange_rate_to_idr',
                'reference_rate_to_idr',
                'exchange_rate_source',
                'exchange_rate_set_at',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->decimal('amount_idr', 20, 2)->nullable()->after('amount');
            $table->string('currency_symbol', 10)->nullable()->after('currency_code');
            $table->decimal('exchange_rate_to_idr', 20, 8)->nullable()->after('currency_symbol');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn(['amount_idr', 'currency_symbol', 'exchange_rate_to_idr']);
        });
    }
};

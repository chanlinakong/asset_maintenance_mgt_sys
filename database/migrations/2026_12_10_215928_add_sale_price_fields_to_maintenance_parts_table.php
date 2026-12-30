<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('maintenance_parts', function (Blueprint $table) {
            $table->decimal('sale_unit_price', 15, 2)
                ->nullable()
                ->after('total_cost');

            $table->decimal('sale_total', 15, 2)
                ->nullable()
                ->after('sale_unit_price');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_parts', function (Blueprint $table) {
            $table->dropColumn([
                'sale_unit_price',
                'sale_total',
            ]);
        });
    }
};
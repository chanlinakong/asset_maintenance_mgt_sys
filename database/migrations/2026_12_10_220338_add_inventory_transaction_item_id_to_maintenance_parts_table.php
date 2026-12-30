<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_parts', function (Blueprint $table) {
            $table->foreignId('inventory_transaction_item_id')
                ->nullable()
                ->after('sale_total')
                ->constrained('inventory_transaction_items')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_parts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_transaction_item_id');
        });
    }
};
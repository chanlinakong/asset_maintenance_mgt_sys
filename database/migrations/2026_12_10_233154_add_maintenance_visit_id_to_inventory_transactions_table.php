<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->foreignId('maintenance_visit_id')
                ->nullable()
                ->after('warehouse_id')
                ->constrained('maintenance_visits')
                ->restrictOnDelete();

            $table->index(
                ['maintenance_visit_id', 'transaction_type', 'status'],
                'inventory_transactions_visit_type_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropIndex(
                'inventory_transactions_visit_type_status_idx'
            );

            $table->dropConstrainedForeignId('maintenance_visit_id');
        });
    }
};
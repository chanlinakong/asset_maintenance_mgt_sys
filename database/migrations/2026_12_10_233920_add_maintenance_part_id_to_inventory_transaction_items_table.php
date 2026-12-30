<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inventory_transaction_items', function (Blueprint $table) {
            $table->foreignId('maintenance_part_id')
                ->nullable()
                ->after('part_id')
                ->constrained('maintenance_parts')
                ->restrictOnDelete();

            $table->index(
                ['maintenance_part_id', 'inventory_transaction_id'],
                'inventory_items_maintenance_part_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('inventory_transaction_items', function (Blueprint $table) {
            $table->dropIndex('inventory_items_maintenance_part_idx');

            $table->dropConstrainedForeignId('maintenance_part_id');
        });
    }
};
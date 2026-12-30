<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_parts', function (Blueprint $table) {
            // Existing records are treated as company-owned.
            $table->string('source', 20)
                ->default('company')
                ->after('part_id');

            // Nullable because customer-supplied parts have no warehouse.
            // Existing records also have no known warehouse assignment yet.
            $table->foreignId('warehouse_id')
                ->nullable()
                ->after('source')
                ->constrained('warehouses')
                ->restrictOnDelete();
        });

        Schema::table('maintenance_parts', function (Blueprint $table) {
            $table->dropForeign('maintenance_parts_part_id_foreign');

            $table->unsignedBigInteger('part_id')
                ->nullable()
                ->change();

            $table->foreign('part_id')
                ->references('id')
                ->on('parts')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Do not silently discard customer-supplied maintenance records.
        if (
            \Illuminate\Support\Facades\DB::table('maintenance_parts')
                ->whereNull('part_id')
                ->exists()
        ) {
            throw new RuntimeException(
                'Cannot rollback: customer-supplied maintenance parts have no catalogue part_id.'
            );
        }

        Schema::table('maintenance_parts', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn(['source', 'warehouse_id']);

            $table->dropForeign('maintenance_parts_part_id_foreign');

            $table->unsignedBigInteger('part_id')
                ->nullable(false)
                ->change();

            $table->foreign('part_id')
                ->references('id')
                ->on('parts')
                ->restrictOnDelete();
        });
    }
};
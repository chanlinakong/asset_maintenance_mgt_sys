<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventory_fifo_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_transaction_item_id')
                ->constrained('inventory_transaction_items')
                ->restrictOnDelete();

            $table->foreignId('inventory_fifo_layer_id')
                ->constrained('inventory_fifo_layers')
                ->restrictOnDelete();

            $table->decimal('quantity', 12, 3);

            $table->decimal('unit_cost', 15, 2);

            $table->decimal('total_cost', 15, 2);

            $table->timestamps();

            // Custom short index name to avoid MySQL's 64-character limit.
            $table->index(
                ['inventory_transaction_item_id', 'inventory_fifo_layer_id'],
                'fifo_alloc_item_layer_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_fifo_allocations');
    }
};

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
        Schema::create('inventory_fifo_layers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->foreignId('part_id')
                ->constrained('parts')
                ->restrictOnDelete();

            // Receipt, return, positive adjustment, or transfer item.
            $table->foreignId('source_transaction_item_id')
                ->constrained('inventory_transaction_items')
                ->restrictOnDelete();

            // Tracks the original layer when stock is returned or transferred.
            $table->foreignId('source_fifo_layer_id')
                ->nullable()
                ->constrained('inventory_fifo_layers')
                ->restrictOnDelete();

            $table->dateTime('received_at');

            $table->decimal('original_quantity', 12, 3);

            $table->decimal('remaining_quantity', 12, 3);

            $table->decimal('unit_cost', 15, 2);

            $table->timestamps();

            $table->index([
                'warehouse_id',
                'part_id',
                'received_at',
                'id',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_fifo_layers');
    }
};

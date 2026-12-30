<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_fifo_return_allocations', function (Blueprint $table) {
            $table->id();

            // The return transaction item.
            $table->foreignId('return_transaction_item_id');

            $table->foreign(
                'return_transaction_item_id',
                'fifo_ret_alloc_item_fk'
            )
                ->references('id')
                ->on('inventory_transaction_items')
                ->restrictOnDelete();

            // The original FIFO allocation consumed by the issue.
            $table->foreignId('original_fifo_allocation_id');

            $table->foreign(
                'original_fifo_allocation_id',
                'fifo_ret_alloc_original_fk'
            )
                ->references('id')
                ->on('inventory_fifo_allocations')
                ->restrictOnDelete();

            $table->decimal('quantity', 12, 3);

            // Preserves the original issue cost.
            $table->decimal('unit_cost', 15, 2);

            $table->decimal('total_cost', 15, 2);

            $table->timestamps();

            $table->index(
                ['return_transaction_item_id', 'original_fifo_allocation_id'],
                'fifo_ret_alloc_item_layer_idx'
            );

            $table->index(
                'original_fifo_allocation_id',
                'fifo_ret_alloc_original_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_fifo_return_allocations');
    }
};

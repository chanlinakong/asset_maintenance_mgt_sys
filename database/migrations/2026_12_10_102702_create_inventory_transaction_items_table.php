<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventory_transaction_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_transaction_id')
                ->constrained('inventory_transactions')
                ->restrictOnDelete();

            $table->foreignId('part_id')
                ->constrained('parts')
                ->restrictOnDelete();

            // Original issue item for stock returns.
            $table->foreignId('related_transaction_item_id')
                ->nullable()
                ->constrained('inventory_transaction_items')
                ->restrictOnDelete();

            // Original item being reversed.
            $table->foreignId('reversal_of_item_id')
                ->nullable()
                ->unique()
                ->constrained('inventory_transaction_items')
                ->restrictOnDelete();

            $table->decimal('quantity', 12, 3);

            // Calculated or confirmed during posting.
            $table->decimal('unit_cost', 15, 2)->nullable();
            $table->decimal('total_cost', 15, 2)->nullable();

            // Used only for adjustment transactions.
            $table->string('adjustment_direction', 20)->nullable();
            $table->string('adjustment_reason', 100)->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['part_id', 'inventory_transaction_id'],
                'inv_trans_items_part_trans_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transaction_items');
    }
};

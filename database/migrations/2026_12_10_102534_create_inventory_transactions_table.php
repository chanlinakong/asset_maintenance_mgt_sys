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
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();

            $table->string('transaction_number', 50)->unique();

            // receipt, issue, return, adjustment, transfer
            $table->string('transaction_type', 30);

            // draft, posted, cancelled
            $table->string('status', 20)->default('draft')->index();

            // Source warehouse for issue/transfer.
            // Destination warehouse for receipt/return.
            // Main warehouse for adjustment.
            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            // Used for warehouse transfers.
            $table->foreignId('related_warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->dateTime('transaction_date');

            $table->string('reference_number', 100)->nullable();

            // References the original transaction when correcting it.
            $table->foreignId('reversal_of_id')
                ->nullable()
                ->unique()
                ->constrained('inventory_transactions')
                ->restrictOnDelete();

            $table->string('reversal_reason', 255)->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('posted_at')->nullable();

            $table->timestamps();

            $table->index(['warehouse_id', 'transaction_type']);
            $table->index(['transaction_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::dropIfExists('inventory_transactions');
    }
};

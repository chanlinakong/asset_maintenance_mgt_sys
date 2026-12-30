<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_replacement_result_parts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('schedule_replacement_result_id');

            // Customer-supplied or company inventory part
            $table->boolean('is_customer_part')->default(false);

            $table->foreignId('part_id')->nullable();

            // Part snapshots
            $table->string('part_code_snapshot', 50)->nullable();
            $table->string('part_name_snapshot', 150)->nullable();

            // Warehouse information
            $table->foreignId('warehouse_id')->nullable();

            $table->string('warehouse_code_snapshot', 30)->nullable();
            $table->string('warehouse_name_snapshot', 150)->nullable();

            $table->decimal('quantity', 12, 3);

            $table->timestamps();

            // Relationships

            $table->foreign(
                'schedule_replacement_result_id',
                'srrp_result_fk'
            )
                ->references('id')
                ->on('schedule_replacement_results')
                ->cascadeOnDelete();

            $table->foreign('part_id', 'srrp_part_fk')
                ->references('id')
                ->on('parts')
                ->nullOnDelete();

            $table->foreign('warehouse_id', 'srrp_warehouse_fk')
                ->references('id')
                ->on('warehouses')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_replacement_result_parts');
    }
};
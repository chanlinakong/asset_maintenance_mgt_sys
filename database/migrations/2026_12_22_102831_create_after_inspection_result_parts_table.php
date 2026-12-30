<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('after_inspection_result_parts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('after_inspection_result_id')
                ->constrained('after_inspection_results')
                ->cascadeOnDelete();

            // false = company part; true = customer part.
            $table->boolean('is_customer_part')->default(false);

            // Only populated for company-owned parts.
            $table->foreignId('part_id')
                ->nullable()
                ->constrained('parts')
                ->restrictOnDelete();

            // Preserve part identity if master data changes.
            $table->string('part_code_snapshot', 50)->nullable();
            $table->string('part_name_snapshot', 150)->nullable();

            // Only populated for company-owned parts.
            $table->foreignId('warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->restrictOnDelete();

            // Preserve warehouse identity for historical display.
            $table->string('warehouse_code_snapshot', 30)->nullable();
            $table->string('warehouse_name_snapshot', 150)->nullable();

            // Supports fractional quantities.
            $table->decimal('quantity', 12, 3);

            $table->timestamps();

            $table->index(
                ['after_inspection_result_id', 'is_customer_part'],
                'after_inspection_result_parts_source_index'
            );

            $table->index('part_id');
            $table->index('warehouse_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('after_inspection_result_parts');
    }
};
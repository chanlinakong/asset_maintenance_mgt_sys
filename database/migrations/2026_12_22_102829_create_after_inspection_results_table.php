<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('after_inspection_results', function (Blueprint $table) {
            $table->id();

            $table->foreignId('after_inspection_id')
                ->constrained('after_inspections')
                ->cascadeOnDelete();

            $table->foreignId('after_inspection_item_id')
                ->constrained('after_inspection_items')
                ->restrictOnDelete();

            // Historical checklist item name.
            $table->string('item_name_snapshot', 150);

            // Whether the actual task was performed.
            $table->boolean('is_completed')->default(false);

            // Remarks for this checklist item.
            $table->text('other')->nullable();

            $table->timestamps();

            $table->unique(
                ['after_inspection_id', 'after_inspection_item_id'],
                'after_inspection_result_item_unique'
            );

            $table->index('after_inspection_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('after_inspection_results');
    }
};
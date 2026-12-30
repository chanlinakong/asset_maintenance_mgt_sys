<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_checklist_results', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inspection_id')
                ->constrained('inspections')
                ->cascadeOnDelete();

            $table->foreignId('defect_type_id')
                ->constrained('defect_types')
                ->restrictOnDelete();

            // Preserve the original checklist title.
            $table->string('title_snapshot', 200);

            // N, UF, NF, NA, Ad, T
            $table->string('result_code', 2);

            $table->boolean('is_left')->default(false);
            $table->boolean('is_right')->default(false);

            $table->text('note')->nullable();

            $table->timestamps();

            // One response per title and defect type per inspection.
            $table->unique(
                ['inspection_id', 'defect_type_id', 'title_snapshot'],
                'inspection_checklist_unique'
            );

            $table->index(
                ['inspection_id', 'result_code'],
                'inspection_checklist_result_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_checklist_results');
    }
};

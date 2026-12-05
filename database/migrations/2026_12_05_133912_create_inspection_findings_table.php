<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_findings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inspection_id')
                ->constrained('inspections')
                ->cascadeOnDelete();

            $table->foreignId('asset_defect_id')
                ->nullable()
                ->constrained('asset_defects')
                ->nullOnDelete();

            $table->foreignId('defect_type_id')
                ->constrained('defect_types')
                ->restrictOnDelete();

            $table->foreignId('recurrence_of_defect_id')
                ->nullable()
                ->constrained('asset_defects')
                ->nullOnDelete();

            // existing, new, recurrence
            $table->string('defect_source', 20)->default('new');

            // Snapshot of the defect at inspection time
            $table->string('title', 200);

            $table->text('description')->nullable();

            // Inspector's observation before maintenance
            $table->text('before_description')->nullable();

            // low, medium, high, critical
            $table->string('severity', 20)->nullable();

            $table->text('inspector_note')->nullable();

            $table->text('recommendation')->nullable();

            $table->boolean('requires_maintenance')->default(false);

            $table->timestamps();

            $table->index(
                ['inspection_id', 'severity'],
                'inspection_findings_inspection_severity_index'
            );

            $table->index(
                ['inspection_id', 'requires_maintenance'],
                'inspection_findings_maintenance_index'
            );

            $table->unique(
                ['inspection_id', 'asset_defect_id'],
                'inspection_findings_defect_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_findings');
    }
};
// The unique constraint prevents the same existing Asset Defect from being added twice to one inspection. New findings can still have multiple rows because their asset_defect_id is initially null.
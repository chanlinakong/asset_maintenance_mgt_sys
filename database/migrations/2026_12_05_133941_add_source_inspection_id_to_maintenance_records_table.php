<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->foreignId('source_inspection_id')
                ->nullable()
                ->after('vehicle_id')
                ->unique('maintenance_records_source_inspection_unique')
                ->constrained('inspections')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropUnique(
                'maintenance_records_source_inspection_unique'
            );

            $table->dropConstrainedForeignId('source_inspection_id');
        });
    }
};
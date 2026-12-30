<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_defects', function (Blueprint $table) {
            $table->foreignId('inspection_type_id')
                ->nullable()
                ->after('defect_type_id')
                ->constrained('inspection_types')
                ->restrictOnDelete();

            $table->index(
                ['crane_id', 'inspection_type_id'],
                'asset_defects_crane_inspection_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('asset_defects', function (Blueprint $table) {
            $table->dropIndex(
                'asset_defects_crane_inspection_type_index'
            );

            $table->dropConstrainedForeignId('inspection_type_id');
        });
    }
};
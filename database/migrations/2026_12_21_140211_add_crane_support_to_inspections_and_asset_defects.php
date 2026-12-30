<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspections', function (Blueprint $table) {
            // Existing records remain vehicle inspections.
            $table->string('asset_type', 20)
                ->default('vehicle')
                ->after('inspection_no');

            // Preserve the existing vehicle foreign key.
            $table->unsignedBigInteger('vehicle_id')
                ->nullable()
                ->change();

            // Crane inspections do not have kilometer readings.
            $table->unsignedInteger('current_kilometers')
                ->nullable()
                ->change();

            $table->foreignId('crane_id')
                ->nullable()
                ->after('vehicle_id')
                ->constrained('cranes')
                ->restrictOnDelete();

            $table->index(
                ['crane_id', 'inspection_date'],
                'inspections_crane_date_index'
            );
        });

        Schema::table('asset_defects', function (Blueprint $table) {
            // Preserve the existing vehicle foreign key.
            $table->unsignedBigInteger('vehicle_id')
                ->nullable()
                ->change();

            $table->foreignId('crane_id')
                ->nullable()
                ->after('vehicle_id')
                ->constrained('cranes')
                ->restrictOnDelete();

            $table->index(
                ['crane_id', 'status'],
                'asset_defects_crane_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('asset_defects', function (Blueprint $table) {
            $table->dropIndex('asset_defects_crane_status_index');
            $table->dropForeign(['crane_id']);
            $table->dropColumn('crane_id');

            $table->unsignedBigInteger('vehicle_id')
                ->nullable(false)
                ->change();
        });

        Schema::table('inspections', function (Blueprint $table) {
            $table->dropIndex('inspections_crane_date_index');
            $table->dropForeign(['crane_id']);
            $table->dropColumn('crane_id');
            $table->dropColumn('asset_type');

            $table->unsignedBigInteger('vehicle_id')
                ->nullable(false)
                ->change();

            $table->unsignedInteger('current_kilometers')
                ->nullable(false)
                ->change();
        });
    }
};

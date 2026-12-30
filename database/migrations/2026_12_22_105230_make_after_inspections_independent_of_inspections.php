<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('after_inspections', function (Blueprint $table) {
            // Unique reference number for the independent module.
            $table->string('after_inspection_no', 30)
                ->nullable()
                ->unique();

            // The asset selected directly by the user.
            $table->string('asset_type', 20)->nullable();

            $table->foreignId('vehicle_id')
                ->nullable()
                ->constrained('vehicles')
                ->restrictOnDelete();

            $table->foreignId('crane_id')
                ->nullable()
                ->constrained('cranes')
                ->restrictOnDelete();

            // Optional future connection to the Inspection module.
            $table->foreignId('inspection_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('after_inspections', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['crane_id']);

            $table->dropUnique(
                ['after_inspection_no']
            );

            $table->dropColumn([
                'after_inspection_no',
                'asset_type',
                'vehicle_id',
                'crane_id',
            ]);

            $table->foreignId('inspection_id')
                ->nullable(false)
                ->change();
        });
    }
};
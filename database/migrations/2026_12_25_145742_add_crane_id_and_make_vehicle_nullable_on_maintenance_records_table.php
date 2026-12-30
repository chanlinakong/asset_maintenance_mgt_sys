<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            // Existing vehicle maintenance records remain valid.
            $table->unsignedBigInteger('vehicle_id')
                ->nullable()
                ->change();

            // Crane maintenance support.
            $table->foreignId('crane_id')
                ->nullable()
                ->after('vehicle_id')
                ->constrained('cranes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Do not roll back while crane maintenance records exist.
        if (Schema::hasColumn('maintenance_records', 'crane_id')) {
            Schema::table('maintenance_records', function (Blueprint $table) {
                $table->dropForeign(['crane_id']);
                $table->dropColumn('crane_id');
            });
        }

        // This rollback requires every maintenance record to have a vehicle.
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->unsignedBigInteger('vehicle_id')
                ->nullable(false)
                ->change();
        });
    }
};

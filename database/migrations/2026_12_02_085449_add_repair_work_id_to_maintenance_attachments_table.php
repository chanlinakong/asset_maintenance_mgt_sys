<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('maintenance_attachments', 'repair_work_id')) {
            Schema::table('maintenance_attachments', function (Blueprint $table) {
                $table->foreignId('repair_work_id')
                    ->nullable();
            });
        }

        // Add the foreign key only if it does not already exist.
        Schema::table('maintenance_attachments', function (Blueprint $table) {
            $table->foreign('repair_work_id')
                ->references('id')
                ->on('maintenance_repair_works')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_attachments', function (Blueprint $table) {
            $table->dropForeign(['repair_work_id']);
        });

        // Keep the column so existing attachment data is not accidentally lost.
    }
};
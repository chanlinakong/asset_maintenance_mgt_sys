<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('maintenance_attachments', function (Blueprint $table) {
            $table->foreignId('maintenance_record_defect_id')
                ->nullable()
                ->after('maintenance_visit_id')
                ->constrained('maintenance_record_defects')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_attachments', function (Blueprint $table) {
            $table->dropForeign(['maintenance_record_defect_id']);
            $table->dropColumn('maintenance_record_defect_id');
        });
    }
};

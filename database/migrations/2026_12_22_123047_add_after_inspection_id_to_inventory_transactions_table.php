<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->foreignId('after_inspection_id')
                ->nullable()
                ->after('maintenance_visit_id')
                ->constrained('after_inspections')
                ->restrictOnDelete();

            $table->index('after_inspection_id');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropForeign(['after_inspection_id']);
            $table->dropIndex(['after_inspection_id']);
            $table->dropColumn('after_inspection_id');
        });
    }
};
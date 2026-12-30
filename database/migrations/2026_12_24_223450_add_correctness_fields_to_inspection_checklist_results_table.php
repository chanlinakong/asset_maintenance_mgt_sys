<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspection_checklist_results', function (Blueprint $table) {
            $table->boolean('is_correct')->default(false);
            $table->boolean('is_incorrect')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('inspection_checklist_results', function (Blueprint $table) {
            $table->dropColumn([
                'is_correct',
                'is_incorrect',
            ]);
        });
    }
};
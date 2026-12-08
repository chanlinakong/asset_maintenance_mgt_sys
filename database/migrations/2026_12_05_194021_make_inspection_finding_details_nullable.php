<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inspection_findings', function (Blueprint $table) {
            $table->text('before_description')->nullable()->change();
            $table->string('severity', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('inspection_findings', function (Blueprint $table) {
            $table->text('before_description')->nullable(false)->change();
            $table->string('severity', 20)->nullable(false)->change();
        });
    }
};
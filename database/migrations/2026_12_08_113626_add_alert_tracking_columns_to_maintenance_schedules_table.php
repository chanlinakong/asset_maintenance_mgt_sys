<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->string('last_alert_status')
                ->nullable()
                ->after('is_active');

            $table->timestamp('last_alerted_at')
                ->nullable()
                ->after('last_alert_status');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->dropColumn([
                'last_alert_status',
                'last_alerted_at',
            ]);
        });
    }
};

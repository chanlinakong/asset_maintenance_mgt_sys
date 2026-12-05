<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();

            $table->string('inspection_no', 30)->unique();

            $table->foreignId('vehicle_id')
                ->constrained('vehicles')
                ->restrictOnDelete();

            $table->foreignId('inspected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->date('inspection_date')->index();

            $table->unsignedInteger('current_kilometers');

            $table->string('inspection_type', 30)->index();

            $table->string('status', 30)
                ->default('draft')
                ->index();

            $table->text('remark')->nullable();

            $table->timestamps();

            $table->index(
                ['vehicle_id', 'inspection_date'],
                'inspections_vehicle_date_index'
            );

            $table->index(
                ['status', 'inspection_date'],
                'inspections_status_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
// inspected_by is nullable to preserve historical inspections if a user account is ever deleted. In normal operation, the application will automatically set it to the authenticated user.
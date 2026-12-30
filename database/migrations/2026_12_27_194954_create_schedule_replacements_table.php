<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_replacements', function (Blueprint $table) {
            $table->id();

            // Source inspection
            $table->foreignId('inspection_id')
                ->nullable();

            // User information
            $table->foreignId('performed_by');
            $table->foreignId('reviewed_by')
                ->nullable();

            // Replacement information
            $table->dateTime('performed_at');
            $table->string('status', 30)->default('draft')->index();
            $table->text('general_notes')->nullable();

            // Submission workflow
            $table->dateTime('submitted_at')->nullable();

            // Review workflow
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();

            // Inventory workflow
            $table->dateTime('inventory_posted_at')->nullable();

            // Reference number
            $table->string('schedule_replacement_no', 30)
                ->nullable()
                ->unique();

            // Asset information
            $table->string('asset_type', 20)->nullable()->index();

            $table->foreignId('vehicle_id')->nullable();
            $table->foreignId('crane_id')->nullable();

            $table->timestamps();

            // Foreign key constraints

            $table->foreign('inspection_id', 'sr_inspection_fk')
                ->references('id')
                ->on('inspections')
                ->nullOnDelete();

            $table->foreign('performed_by', 'sr_performed_by_fk')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('reviewed_by', 'sr_reviewed_by_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('vehicle_id', 'sr_vehicle_fk')
                ->references('id')
                ->on('vehicles')
                ->restrictOnDelete();

            $table->foreign('crane_id', 'sr_crane_fk')
                ->references('id')
                ->on('cranes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_replacements');
    }
};
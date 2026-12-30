<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('after_inspections', function (Blueprint $table) {
            $table->id();

            // Link to original inspection, not displayed as its number in the UI.
            $table->foreignId('inspection_id')
                ->constrained('inspections')
                ->restrictOnDelete();

            $table->foreignId('performed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('performed_at');

            // draft, in_progress, submitted, returned, approved
            $table->string('status', 30)->default('draft');

            $table->text('general_notes')->nullable();

            $table->dateTime('submitted_at')->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('reviewed_at')->nullable();

            // Prevent duplicate inventory posting.
            $table->dateTime('inventory_posted_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'performed_at']);
            $table->index('inspection_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('after_inspections');
    }
};
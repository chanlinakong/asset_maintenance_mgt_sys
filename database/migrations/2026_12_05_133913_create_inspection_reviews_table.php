<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inspection_id')
                ->constrained('inspections')
                ->cascadeOnDelete();

            $table->foreignId('reviewer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // returned, accepted, maintenance_required
            $table->string('decision', 30);

            $table->text('remark')->nullable();

            $table->dateTime('reviewed_at');

            $table->timestamps();

            $table->index(
                ['inspection_id', 'reviewed_at'],
                'inspection_reviews_history_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_reviews');
    }
};
// the history stays in inspection_reviews.
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_replacement_results', function (Blueprint $table) {
            $table->id();

            $table->foreignId('schedule_replacement_id');
            $table->foreignId('schedule_replacement_item_id');

            // Preserve the original checklist item name
            $table->string('item_name_snapshot', 150);

            $table->boolean('is_completed')->default(false);

            $table->text('other')->nullable();

            $table->timestamps();

            // Relationships

            $table->foreign(
                'schedule_replacement_id',
                'srr_replacement_fk'
            )
                ->references('id')
                ->on('schedule_replacements')
                ->cascadeOnDelete();

            $table->foreign(
                'schedule_replacement_item_id',
                'srr_item_fk'
            )
                ->references('id')
                ->on('schedule_replacement_items')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_replacement_results');
    }
};
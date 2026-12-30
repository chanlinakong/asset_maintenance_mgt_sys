<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crane_attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('crane_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');

            $table->timestamps();

            $table->index('crane_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crane_attachments');
    }
};
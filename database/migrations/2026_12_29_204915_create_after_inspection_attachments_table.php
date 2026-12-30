<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('after_inspection_attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('after_inspection_result_id')
                ->nullable()
                ->constrained('after_inspection_results')
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Used while the parent After Inspection has not been saved.
            $table->uuid('upload_token')->nullable();

            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type', 100);
            $table->unsignedBigInteger('file_size');

            $table->string('attachment_type', 30)->default('other');

            // Temporary uploads expire if they are never attached to a result.
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->index(
                ['uploaded_by', 'upload_token'],
                'after_inspection_attachments_token_user_index'
            );

            $table->index(
                ['after_inspection_result_id', 'created_at'],
                'after_inspection_attachments_result_created_index'
            );

            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('after_inspection_attachments');
    }
};
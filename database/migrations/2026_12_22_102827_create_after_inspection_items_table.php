<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('after_inspection_items', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);

            // vehicle or crane
            $table->string('asset_type', 20);

            // FCC or TCC; null for vehicles
            $table->string('crane_type', 10)->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['asset_type', 'crane_type', 'is_active', 'sort_order'],
                'after_inspection_items_asset_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('after_inspection_items');
    }
};
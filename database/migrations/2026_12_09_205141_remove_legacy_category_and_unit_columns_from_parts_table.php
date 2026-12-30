
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->dropColumn([
                'category',
                'unit',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->string('category', 100)
                ->nullable()
                ->after('name');

            $table->string('unit', 30)
                ->default('piece')
                ->after('category_id');
        });
    }
};

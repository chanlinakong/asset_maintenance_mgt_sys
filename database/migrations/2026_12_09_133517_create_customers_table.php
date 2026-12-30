
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();

            $table->string('customer_code', 30)->unique();

            // organization or individual
            $table->string('customer_type', 30)->index();

            $table->string('name', 150);

            $table->string('contact_person', 150)->nullable();

            $table->string('phone', 50)->nullable();
            $table->string('email', 150)->nullable();

            $table->string('tax_identification_number', 100)->nullable();

            $table->text('address')->nullable();

            $table->text('notes')->nullable();

            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};

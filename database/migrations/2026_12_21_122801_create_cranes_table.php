
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cranes', function (Blueprint $table) {
            $table->id();

            // Asset ownership
            // internal = owned by your organization
            // customer = owned by an external customer
            // $table->string('ownership_type', 20)
            //     ->default('customer')
            //     ->index();

            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->restrictOnDelete();

            // Crane identification
            $table->string('crane_code', 50)->unique();

            // FCC or TCC
            $table->string('crane_type', 20)->index();

            $table->string('crane_name', 150)->nullable();

            // Manufacturer information
            $table->string('manufacturer', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->nullable();

            // Lifting capacity
            // $table->decimal('lifting_capacity', 12, 2)->nullable();
            // $table->string('capacity_unit', 20)->nullable();

            $table->date('installation_date')->nullable();

            // Current crane status
            $table->string('status', 30)
                ->default('active')
                ->index();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cranes');
    }
};

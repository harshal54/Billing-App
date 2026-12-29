<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(config('tables.carts'), function (Blueprint $table) {
            $table->id()->comment('PK');

            $table->unsignedBigInteger('patient_id')
                ->comment('mbs_patients Tbl PK field value');

            $table->unsignedBigInteger('service_id')
                ->comment('mbs_services Tbl PK field value');

            $table->integer('quantity')
                ->comment('billed quantity');

            // timestamps NOT NULL (as per DB)
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            // Indexes
            $table->index('patient_id');
            $table->index('service_id');

            // Foreign keys
            $table->foreign('patient_id')
                ->references('id')
                ->on(config('tables.patient_details'))
                ->cascadeOnDelete();

            $table->foreign('service_id')
                ->references('id')
                ->on(config('tables.services'))
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('tables.carts'));
    }
};

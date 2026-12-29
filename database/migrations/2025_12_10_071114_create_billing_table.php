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
        Schema::create(config('tables.billing'), function (Blueprint $table) {
            $table->id();

            // Foreign Keys
            $table->unsignedBigInteger('user_id')
                ->comment('PK of users table');

            $table->unsignedBigInteger('patient_id')
                ->comment('PK of patients table');

            $table->unsignedBigInteger('service_id')
                ->comment('PK of services table');

            // Billing Details
            $table->integer('quantity');

            $table->decimal('mbs_price', 10, 2)->default(0.00);
            $table->decimal('ama_price', 10, 2)->default(0.00);

            $table->text('description')->nullable();

            $table->string('invoice_no')->nullable();

            $table->string('location',500)->comment('hospital location');
             $table->timestamp('bill_created_at')
                ->nullable()
                ->comment('Actual bill creation datetime');
            $table->dateTime('service_datetime')->nullable()->after('location');
            $table->timestamp('bill_created_at')->nullable()->useCurrent()->change();

            // Timestamps & Soft Deletes
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('user_id');
            $table->index('patient_id');
            $table->index('service_id');

            // Foreign Key Constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(config('tables.users'))
                ->cascadeOnDelete();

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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(config('tables.billing'), function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['patient_id']);
            $table->dropForeign(['service_id']);
        });

        Schema::dropIfExists(config('tables.billing'));
    }
};

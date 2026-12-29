<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create(config('tables.patient_details'), function (Blueprint $table) {

            $table->bigIncrements('id');

            $table->unsignedBigInteger('user_id')
                ->comment('Users table PK (Doctor)');
            $table->string('local_id');

            $table->string('hospital_ur_number')->nullable();

            $table->string('patient_name');

            $table->string('dob');

            $table->enum('gender', ['Male', 'Female', 'Other'])
                ->default('Female');

            $table->string('medicare_number')->nullable();

            $table->string('health_fund')->nullable();

            $table->string('health_fund_membership_number')->nullable();

            $table->tinyInteger('is_billed')
                ->default(1)
                ->comment('1 = active bill , 0 = inactive bill');

            $table->string('location',500)->comment('hospital location');
            $table->string('pdf_path',500)->comment('pdf path');

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')
                ->references('id')
                ->on(config('tables.users'))
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('tables.patient_details'));
    }
};

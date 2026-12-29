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
        Schema::create(config('tables.designations'), function (Blueprint $table) {

            // Primary Key
            $table->increments('id')->comment('PK');

            // Designation name
            $table->string('designation_name', 50);

            // Status: 1 = Active, 0 = Inactive
            $table->tinyInteger('designation_status')
                ->default(1)
                ->comment('1=>Active, 0=>In-active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('tables.designations'));
    }
};

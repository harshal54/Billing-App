<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create(config('tables.services'), function (Blueprint $table) {

            $table->bigIncrements('id')
                ->comment('PK Field');

            $table->string('service_name')
                ->comment('Service name');

            $table->string('service_code')
                ->comment('Comma separated services code');

            $table->text('description')
                ->nullable()
                ->comment('Service Detail');

             $table->longText('suggestion')
                ->nullable()
                ->comment('Suggestion for the service');

            $table->tinyInteger('service_status')
                ->default(1)
                ->comment('1=>Active, 0=>In-active');

            $table->decimal('mbs_price', 10, 2)
                ->default(0.00);

            $table->integer('order_number')
                ->default(0)
                ->comment('Determines the display order of services. Higher numbers appear last.');

            $table->decimal('ama_price', 10, 2)->nullable();

            $table->string('excluded_items')
                ->nullable();

            $table->string('suggested_items')
                ->nullable();

            $table->timestamps();     // created_at, updated_at (nullable by default)
            $table->softDeletes();    // deleted_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('tables.services'));
    }
};

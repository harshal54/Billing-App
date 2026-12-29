<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create(config('tables.service_categories'), function (Blueprint $table) {

            $table->bigIncrements('id');

            $table->unsignedBigInteger('parent_id')
                ->nullable()
                ->comment('service_categories table PK field value');

            $table->string('category_name')
                ->comment('Unique category name');

            $table->tinyInteger('category_status')
                ->default(1)
                ->comment('1=>Active, 0=>In-Active');

            $table->integer('order_number')
                ->default(0)
                ->comment('Determines the display order of categories. Higher numbers appear last.');

            $table->string('icon')
                ->nullable()
                ->comment('Only for parent category');

            $table->timestamps();
            $table->softDeletes();

            $table->index('parent_id');

            $table->foreign('parent_id')
                ->references('id')
                ->on(config('tables.service_categories'))
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('tables.service_categories'));
    }
};

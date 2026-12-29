<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('tables.service_category_map'), function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('category_id');

            $table->timestamps();

            // Foreign Keys
            $table->foreign('service_id')
                ->references('id')->on(config('tables.services'))
                ->onDelete('cascade');

            $table->foreign('category_id')
                ->references('id')->on(config('tables.service_categories'))
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('tables.service_category_map'));
    }
};

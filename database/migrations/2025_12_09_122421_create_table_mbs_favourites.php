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
        Schema::create(config('tables.favourites'), function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys (optional but recommended)
            $table->foreign('service_id')->references('id')->on(config('tables.services'))->comment('services Tbl PK field value')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on(config('tables.users'))->comment('users Tbl PK field value')->onDelete('cascade');

            // Prevent duplicate favourites
            $table->unique(['service_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tables.favourites');
    }
};

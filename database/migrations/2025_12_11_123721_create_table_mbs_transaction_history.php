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
        Schema::create(config('tables.transaction_history'), function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('user_id')->index();
            $table->string('transaction_id', 255);

            $table->decimal('price', 10, 2)->nullable();
            $table->timestamp('renew_at')->nullable();

            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on(config('tables.users'))->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('tables.transaction_history'));
    }
};

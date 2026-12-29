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
        Schema::create(config('tables.subscription_package'), function (Blueprint $table) {
            $table->id();
            $table->string('plan_name',100);
            $table->enum('type',['monthly','yearly'])->default('monthly');
            $table->integer('duration')->default(30)->comment('Duration in Days');
            $table->decimal('amount',10,2)->comment('Price in AUD/local currancy');
            $table->text('description')->nullable()->comment('Plan description for users');
            $table->string('product_id',255)->unique()->comment('Google Play / App Store product identifier');
            $table->boolean('active')->default(1)->comment('1 = Active, 0 = Inactive');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('tables.subscription_package'));
    }
};

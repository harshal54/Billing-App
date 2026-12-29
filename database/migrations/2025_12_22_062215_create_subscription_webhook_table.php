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
        Schema::create(config('tables.subscription_webhook'), function (Blueprint $table) {
             $table->id();

            // Transaction identifier (permanent)
            $table->string('originalTransactionId', 500)->comment('Links to permanent transaction ID');

            // Webhook notification type
            // Android: 2=renewed, 3=cancelled, 4=purchased, 13=expired
            // iOS: subscribed, did_renew, did_change_renewal_status, expired
            $table->string('notification_type', 100)->nullable()->comment('Type of notification received');
            $table->string('message_id')->nullable();
            // Raw webhook data from store
            $table->longText('data')->comment('Complete JSON webhook payload');

            // Platform
            $table->enum('type', ['android', 'ios'])->comment('Platform that sent webhook');

            // Processing status
            // 1 = Pending processing, 2 = Processed successfully
            $table->integer('status')->default(1)->comment('1=pending, 2=processed');

            $table->timestamps();

            // Indexes
            $table->index(['originalTransactionId', 'status']);
            $table->index('notification_type');
            $table->index('message_id');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('tables.subscription_webhook'));
    }
};

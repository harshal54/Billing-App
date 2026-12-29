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
        Schema::create(config('tables.subscribed_org_transaction'), function (Blueprint $table) {
             $table->id();
            
            // User reference
            $table->foreignId('user_id')->constrained(config('tables.users'))->onDelete('cascade');
            
            // Permanent transaction identifier
            // Android: purchaseToken
            // iOS: originalTransactionId
            $table->string('transactionId', 500)->unique()->comment('Permanent purchase identifier from store');
            
            // Device platform
            $table->enum('deviceType', ['android', 'ios'])->comment('Platform where purchase was made');
            
            // Raw purchase data from store (for debugging/verification)
            $table->text('request_payload')->nullable()->comment('Raw JSON data from purchase request');
            
            $table->timestamps();
            
            // Indexes
            $table->index('transactionId');
            $table->index(['user_id', 'deviceType']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('tables.subscribed_org_transaction'));
    }
};

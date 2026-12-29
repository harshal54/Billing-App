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
        Schema::create(config('tables.user_subscription'), function (Blueprint $table) {
            $table->id();
            // User and package reference
            $table->foreignId('user_id')->constrained(config('tables.users'))->onDelete('cascade');
            $table->foreignId('subscription_id')->constrained(config('tables.subscription_package'))->onDelete('cascade');
            $table->unsignedBigInteger('pending_subscription_id')->nullable()->default(0)->comment('Reference to pending subscription if any');
            // Transaction identifiers
            // Android: orderId (changes every renewal)
            // iOS: transactionId (changes every renewal)
            $table->string('transaction_id', 255)->nullable()->comment('Specific transaction ID for this purchase/renewal');

            // Android: purchaseToken (PERMANENT - never changes)
            // iOS: originalTransactionId (PERMANENT - never changes)
            $table->string('originalTransactionId', 500)->comment('Permanent identifier linking all renewals together');

            // Payment details
            $table->enum('payment_gateway', ['android', 'ios'])->comment('Purchase platform');
            $table->timestamp('subscribed_at')->comment('When subscription started');
            $table->timestamp('expires_at')->comment('When subscription expires');
            $table->boolean('is_recurring')->default(1)->comment('1 = Auto-renewable, 0 = Manual renewal');
            $table->decimal('amount', 10, 2)->comment('Amount paid for this subscription');
            $table->string('currency', 10)->default('AUD')->comment('Currency code (USD, EUR, etc.)');

            // Subscription state
            $table->enum('status', ['active', 'expired', 'cancelled', 'revoked'])
                ->default('active')
                ->comment('active = Currently subscribed, expired = Ended, cancelled = User cancelled, revoked = Refunded');

            // Transaction type for tracking upgrades/downgrades
            // 1 = Initial Purchase, 2 = Renewal, 3 = Downgrade, 4 = Upgrade
            $table->integer('transaction_type')->nullable()->comment('1=purchase, 2=renewal, 3=downgrade, 4=upgrade');

            // Email notification tracking
            $table->boolean('is_expire_email_sent')->nullable()->comment('1 = Expiry email sent to user');

            $table->timestamps();

            // Indexes for faster queries
            $table->index(['user_id', 'status']);
            $table->index('originalTransactionId');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('tables.user_subscription'));
    }
};

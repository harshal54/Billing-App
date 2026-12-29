<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPackages;
use App\Models\SubscriptionWebhook;
use App\Models\SubscribedOrgTransaction;
use App\Models\User;
use App\Models\UserSubscription;
use App\Traits\PurchaseTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SubscriptionController extends BaseApiController
{
    use PurchaseTrait;

    // Get all active subscription packages
    public function getSubscriptionPackages()
    {
        try {
            $packages = SubscriptionPackages::active()
                ->select(['id', 'plan_name', 'type', 'duration', 'amount', 'description', 'product_id'])
                ->orderBy('amount', 'asc')
                ->get();

            return response()->json([
                'status' => true,
                'message' => 'Subscription packages retrieved successfully',
                'data' => $packages
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching subscription packages: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch subscription packages',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    // Verify purchase from Google Play or App Store
    public function verifyPurchase(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'platform' => 'required|in:android,ios',
                'productId' => 'required|string',
                'purchaseToken' => 'required_if:platform,android',
                'receiptData' => 'required_if:platform,ios',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation error.',
                    'errors' => $validator->errors()->first()
                ], 422);
            }

            $platform = $request->platform;
            $productId = $request->productId;
            $userId = auth()->id();

            // Get correct package name based on platform
            $packageName = $platform === 'android'
                ? config('services.google.package_name')
                : env('services.apple.IOS_BUNDLE_ID');

            $package = SubscriptionPackages::where('product_id', $productId)
                ->where('active', 1)
                ->first();

            if (!$package) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid product ID'
                ], 404);
            }

            DB::beginTransaction();

            if ($platform === 'android') {
                $result = $this->verifyAndroidPurchase(
                    $packageName,
                    $productId,
                    $request->purchaseToken,
                    $package,
                    $userId
                );
            } else {
                $result = $this->verifyIosPurchase(
                    $request->receiptData,
                    $productId,
                    $package,
                    $userId
                );
            }

            if (!$result['status']) {
                DB::rollBack();
                return response()->json($result, 400);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Subscription purchased successfully',
                'data' => $result['data']
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error verifying purchase: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to verify purchase',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getMySubscription()
    {
        try {
            $userId = auth()->id();

            //  Get latest non-expired subscription (active OR cancelled)
            $subscription = UserSubscription::with('package', 'user')
                ->where('user_id', $userId)
                ->where('expires_at', '>', now())
                ->whereIn('status', ['active', 'cancelled'])
                ->latest('id')
                ->first();

            if (! $subscription) {
                return response()->json([
                    'status' => true,
                    'data' => [
                        'has_subscription' => false,
                        'is_cancelled'     => false,
                        'message' => 'No active subscription found'
                    ]
                ], 200);
            }

            $daysRemaining = max(
                0,
                ceil(now()->diffInDays($subscription->expires_at, false))
            );

            return response()->json([
                'status' => true,
                'data' => [
                    'has_subscription' => true,

                    //  important flag for frontend
                    'is_cancelled' => $subscription->status === 'cancelled',

                    'bill_count' => $subscription->package->id == 3
                        ? 'Unlimited'
                        : $subscription->user->bill_count,

                    'subscription' => [
                        'id' => $subscription->id,
                        'plan_name' => $subscription->package->plan_name,
                        'type' => $subscription->package->type,
                        'purchase_platform' => $subscription->payment_gateway,
                        'subscribed_at' => $subscription->subscribed_at->format('Y-m-d H:i:s'),
                        'expires_at' => $subscription->expires_at->format('Y-m-d H:i:s'),
                        'days_remaining' => $daysRemaining,
                        'is_recurring' => $subscription->is_recurring,
                        'status' => $subscription->status, // active OR cancelled
                        'amount' => $subscription->amount,
                        'currency' => $subscription->currency
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching user subscription: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    // Get user's subscription history
    public function getSubscriptionHistory()
    {
        try {
            $userId = auth()->id();

            $subscriptions = UserSubscription::with('package')
                ->where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($subscription) {
                    $transactionTypes = [1 => 'purchase', 2 => 'renewal', 3 => 'downgrade', 4 => 'upgrade'];

                    return [
                        'id' => $subscription->id,
                        'plan_name' => $subscription->package->plan_name,
                        'type' => $subscription->package->type,
                        'subscribed_at' => $subscription->subscribed_at->format('Y-m-d'),
                        'expires_at' => $subscription->expires_at->format('Y-m-d'),
                        'amount' => $subscription->amount,
                        'currency' => $subscription->currency,
                        'status' => $subscription->status,
                        'transaction_type' => $transactionTypes[$subscription->transaction_type] ?? 'unknown',
                        'payment_gateway' => $subscription->payment_gateway,
                        'is_recurring' => $subscription->is_recurring
                    ];
                });

            return response()->json([
                'status' => true,
                'message' => 'Subscription history retrieved successfully',
                'data' => $subscriptions
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching subscription history: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch subscription history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

   public function cancelSubscription(Request $request)
    {
        try {
            $userId = auth()->id();

            /**
             *  Find the currently active subscription
             */
            $subscription = UserSubscription::where('user_id', $userId)
                ->where('status', 'active')
                ->where('subscribed_at', '<=', now())
                ->where('expires_at', '>', now())
                ->orderBy('expires_at', 'asc')
                ->first();

            if (!$subscription) {
                return response()->json([
                    'status' => false,
                    'message' => 'No active subscription found'
                ], 404);
            }

            /**
             *  CANCEL WITH GOOGLE PLAY (if Android subscription)
             */
            if ($subscription->payment_gateway === 'android') {
                $cancelResult = $this->cancelGooglePlaySubscription($subscription);

                if (!$cancelResult['status']) {
                    return response()->json([
                        'status' => false,
                        'message' => $cancelResult['message']
                    ], 400);
                }
            }

            /**
             *  Update local database
             */
            $subscription->update([
                'status' => 'cancelled',
                'is_recurring' => false
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Subscription cancelled successfully',
                'data' => [
                    'subscription_id' => $subscription->id,
                    'expires_at' => $subscription->expires_at->format('Y-m-d H:i:s')
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error cancelling subscription: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to cancel subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    // Restore purchase on new device
    public function restorePurchase(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'platform' => 'required|in:android,ios',
                'purchaseToken' => 'required_if:platform,android',
                // 'productId' => 'required_if:platform,android',
                'receiptData' => 'required_if:platform,ios',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $platform = $request->platform;
            $packageName = $platform === 'android'
                ? config('services.google.package_name')
                : env('services.apple.IOS_BUNDLE_ID');

            $userId = auth()->id();
            $platform = $request->platform;

            DB::beginTransaction();

            if ($platform === 'android') {
                // $result = $this->restoreAndroidPurchase(
                //     $packageName,
                //     $request->productId,
                //     $request->purchaseToken,
                //     $userId
                // );
                 /**
                 *  Resolve productId SERVER-SIDE using purchaseToken
                 */
                    /**
                     *  Step 1: Find existing subscription using purchaseToken
                     */
                    $existingSubscription = UserSubscription::where('originalTransactionId', $request->purchaseToken)
                        // ->where('user_id', $userId)
                        ->latest()
                        ->first();

                    if (! $existingSubscription) {
                        DB::rollBack();
                        return response()->json([
                            'status' => false,
                            'message' => 'No subscription found for this purchase token'
                        ], 400);
                    }

                    /**
                     *  Step 2: Get product_id from mbs_subscription_package
                     */
                    $package = SubscriptionPackages::find($existingSubscription->subscription_id);

                    if (! $package || empty($package->product_id)) {
                        DB::rollBack();
                        return response()->json([
                            'status' => false,
                            'message' => 'Unable to determine product ID from subscription package'
                        ], 400);
                    }

                    $productId = $package->product_id;

                    /**
                     * Step 3: Restore Android purchase
                     */
                    $result = $this->restoreAndroidPurchase(
                        $packageName,
                        $productId,
                        $request->purchaseToken,
                        $userId
                    );

            } else {
                $result = $this->restoreIosPurchase(
                    $request->receiptData,
                    $userId
                );
            }

            if (!$result['status']) {
                DB::rollBack();
                return response()->json($result, 400);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Purchase restored successfully',
                'data' => $result['data']
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error restoring purchase: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to restore purchase',
                'error' => $e->getMessage()
            ], 500);
        }
    }


     public function handleAndroidWebhook(Request $request)
    {
        try {
            Log::info('Android webhook received', ['payload' => $request->all()]);

            $encodedMessage = $request->input('message.data');

            if (!$encodedMessage) {
                Log::warning('Android webhook: Missing message.data');
                return response()->json(['status' => 'success'], 200);
            }

            $decodedData = base64_decode($encodedMessage);
            $webhookData = json_decode($decodedData, true);

            if (!$webhookData) {
                Log::warning('Android webhook: Invalid JSON');
                return response()->json(['status' => 'success'], 200);
            }

            if (isset($webhookData['testNotification'])) {
                Log::info('Android test notification received');
                return response()->json(['status' => 'success'], 200);
            }

            $subscriptionNotification = $webhookData['subscriptionNotification'] ?? null;
            if (!$subscriptionNotification) {
                Log::warning('Android webhook: No subscriptionNotification');
                return response()->json(['status' => 'success'], 200);
            }

            $purchaseToken = $subscriptionNotification['purchaseToken'] ?? null;
            $notificationType = $subscriptionNotification['notificationType'] ?? null;

            if (!$purchaseToken || !$notificationType) {
                Log::warning('Android webhook: Missing purchaseToken or notificationType');
                return response()->json(['status' => 'success'], 200);
            }

            $messageId = $request->input('message.messageId');

            $alreadyProcessed = SubscriptionWebhook::where('originalTransactionId', $purchaseToken)
                ->where('notification_type', $notificationType)
                ->where('message_id', $messageId)
                ->exists();

            if ($alreadyProcessed) {
                Log::info('Android webhook already processed', ['messageId' => $messageId]);
                return response()->json(['status' => 'success'], 200);
            }

            SubscriptionWebhook::create([
                'originalTransactionId' => $purchaseToken,
                'notification_type' => $notificationType,
                'message_id' => $messageId,
                'data' => json_encode($webhookData),
                'type' => 'android',
                'status' => 1
            ]);

            $this->processAndroidWebhook($webhookData);

            return response()->json(['status' => 'success'], 200);

        } catch (\Exception $e) {
            Log::error('Android webhook handler error', [
                'error' => $e->getMessage()
            ]);

            return response()->json(['status' => 'success'], 200);
        }
    }

    // Webhook handler for iOS (Apple App Store)
    public function handleIosWebhook(Request $request)
    {
        try {
            Log::info('iOS webhook received', ['data' => $request->all()]);

            $signedPayload = $request->input('signedPayload');
            if (!$signedPayload) {
                return response()->json(['status' => 'error'], 400);
            }

            // Decode the main JWT
            $parts = explode('.', $signedPayload);
            if (count($parts) !== 3) {
                return response()->json(['status' => 'error'], 400);
            }

            $payload = json_decode(base64_decode($parts[1]), true);
            if (!$payload) {
                return response()->json(['status' => 'error'], 400);
            }

            Log::info('iOS webhook decoded', ['payload' => $payload]);

            $notificationType = $payload['notificationType'] ?? null;

            // Decode the transaction info JWT (nested)
            $signedTransactionInfo = $payload['data']['signedTransactionInfo'] ?? null;
            if (!$signedTransactionInfo) {
                return response()->json(['status' => 'error'], 400);
            }

            // Decode transaction JWT
            $transactionParts = explode('.', $signedTransactionInfo);
            if (count($transactionParts) !== 3) {
                return response()->json(['status' => 'error'], 400);
            }

            $transactionData = json_decode(base64_decode($transactionParts[1]), true);
            if (!$transactionData) {
                return response()->json(['status' => 'error'], 400);
            }

            $originalTransactionId = $transactionData['originalTransactionId'] ?? null;
            $transactionId = $transactionData['transactionId'] ?? null; //  NEW: Get unique transaction ID
            $productId = $transactionData['productId'] ?? null;

            if (!$originalTransactionId || !$transactionId || !$productId) {
                return response()->json(['status' => 'error'], 400);
            }

            Log::info('iOS webhook transaction data', ['transaction' => $transactionData]);

            //  FIX: Check if THIS SPECIFIC TRANSACTION was already processed
            // Use transactionId (unique per renewal) instead of just originalTransactionId
            $existingWebhook = SubscriptionWebhook::where('originalTransactionId', $originalTransactionId)
                ->where('notification_type', $notificationType)
                ->whereRaw("JSON_EXTRACT(data, '$.transaction.transactionId') = ?", [$transactionId]) //  Check specific transaction
                ->whereRaw("JSON_EXTRACT(data, '$.transaction.productId') = ?", [$productId])
                ->where('status', 2)
                ->first();

            if ($existingWebhook) {
                Log::info('iOS webhook already processed for this transaction', [
                    'originalTransactionId' => $originalTransactionId,
                    'transactionId' => $transactionId,
                    'productId' => $productId,
                    'notificationType' => $notificationType
                ]);
                return response()->json(['status' => 'success'], 200);
            }

            //  Check if this transaction is pending
            $pendingWebhook = SubscriptionWebhook::where('originalTransactionId', $originalTransactionId)
                ->where('notification_type', $notificationType)
                ->whereRaw("JSON_EXTRACT(data, '$.transaction.transactionId') = ?", [$transactionId])
                ->whereRaw("JSON_EXTRACT(data, '$.transaction.productId') = ?", [$productId])
                ->where('status', 1)
                ->first();

            if (!$pendingWebhook) {
                // Create new webhook record
                SubscriptionWebhook::create([
                    'originalTransactionId' => $originalTransactionId,
                    'notification_type' => $notificationType,
                    'data' => json_encode([
                        'payload' => $payload,
                        'transaction' => $transactionData,
                        'productId' => $productId,
                        'transactionId' => $transactionId // Store for easy filtering
                    ]),
                    'type' => 'ios',
                    'status' => 1
                ]);

                Log::info('iOS webhook created - new transaction', [
                    'originalTransactionId' => $originalTransactionId,
                    'transactionId' => $transactionId,
                    'productId' => $productId
                ]);
            } else {
                Log::info('iOS webhook pending - reprocessing', [
                    'originalTransactionId' => $originalTransactionId,
                    'transactionId' => $transactionId,
                    'productId' => $productId,
                    'notificationType' => $notificationType,
                    'webhookAge' => $pendingWebhook->created_at->diffInSeconds(now()) . 's'
                ]);
            }

            // Process webhook
            $this->processIosWebhook($notificationType, $transactionData, $payload);

            return response()->json(['status' => 'success'], 200);
        } catch (\Exception $e) {
            Log::error('Error handling iOS webhook: ' . $e->getMessage());
            return response()->json(['status' => 'error'], 500);
        }
    }

    private function processAndroidWebhook($webhookData)
    {
        try {
            if (!isset($webhookData['subscriptionNotification'])) {
                Log::warning('Android webhook: Invalid payload');
                return;
            }

            $subscriptionNotification = $webhookData['subscriptionNotification'];
            $purchaseToken = $subscriptionNotification['purchaseToken'];
            $notificationType = $subscriptionNotification['notificationType'];

            //  Get current ACTIVE subscription only
            $subscription = UserSubscription::where('originalTransactionId', $purchaseToken)
                ->where('status', 'active')
                ->latest('id')
                ->first();

            if (!$subscription) {
                Log::warning('Android webhook: Active subscription not found', [
                    'purchaseToken' => $purchaseToken,
                    'type' => $notificationType
                ]);
                return;
            }

            switch ($notificationType) {

                case 2: // SUBSCRIPTION_RENEWED
                    $this->handleAndroidRenewal($subscription, $webhookData);
                    break;

                case 3: // SUBSCRIPTION_CANCELED (Auto-renew OFF)
                    $expiryTimeMillis = $webhookData['expiryTimeMillis'] ?? null;
                    $subscription->update([
                        'status' => 'cancelled',
                        'is_recurring' => false,
                        'expires_at' => $expiryTimeMillis
                            ? Carbon::createFromTimestampMs($expiryTimeMillis)
                            : $subscription->expires_at,
                    ]);

                    Log::info('Android subscription cancelled from Google Play', [
                        'subscription_id' => $subscription->id,
                        'purchaseToken' => $purchaseToken,
                        'expires_at' => $subscription->expires_at

                    ]);
                    break;

                case 12: // SUBSCRIPTION_REVOKED (Refund / chargeback)
                    $subscription->update([
                        'status' => 'revoked',
                        'is_recurring' => false,
                        'expires_at' => now()
                    ]);

                    Log::info('Android subscription revoked', [
                        'subscription_id' => $subscription->id
                    ]);
                    break;

                case 13: // SUBSCRIPTION_EXPIRED
                    $subscription->update([
                        'status' => 'expired',
                        'is_recurring' => false,
                        'expires_at' => $subscription->expires_at ?? now()

                    ]);

                    Log::info('Android subscription expired', [
                        'subscription_id' => $subscription->id
                    ]);
                    break;
            }

            //  Mark webhook as processed
            SubscriptionWebhook::where('originalTransactionId', $purchaseToken)
                ->where('status', 1)
                ->update(['status' => 2]);

        } catch (\Exception $e) {
            Log::error('Error processing Android webhook', [
                'error' => $e->getMessage()
            ]);
        }
    }

    private function handleAndroidRenewal($oldSubscription, $webhookData)
    {
        try {

            Log::info('Android renewal webhook data', $webhookData);

            //  Do NOT renew cancelled subscriptions
            if ($oldSubscription->status === 'cancelled') {
                Log::info('Renewal skipped: subscription is cancelled', [
                    'subscription_id' => $oldSubscription->id
                ]);
                return;
            }

            $subscriptionNotification = $webhookData['subscriptionNotification'] ?? null;

            if (!$subscriptionNotification) {
                Log::error('subscriptionNotification missing');
                return;
            }

            $packageName   = config('services.google.package_name');
            $productId     = $subscriptionNotification['subscriptionId'];
            $purchaseToken = $subscriptionNotification['purchaseToken'];

            // Get Google Access Token (Your existing function)
            $accessToken = $this->getGoogleAccessToken();

            if (!$accessToken) {
                Log::error('Unable to get Google access token');
                return;
            }

            /**
             * Call Google API to get REAL expiryTimeMillis
             */
            $apiUrl = "https://androidpublisher.googleapis.com/androidpublisher/v3/applications/{$packageName}/purchases/subscriptions/{$productId}/tokens/{$purchaseToken}";

            $response = \Illuminate\Support\Facades\Http::withToken($accessToken)->get($apiUrl);

            if (!$response->successful()) {
                Log::error('Failed to fetch subscription details from Google', [
                    'response' => $response->body()
                ]);
                return;
            }

            $googleData = $response->json();

            $expiryTimeMillis = $googleData['expiryTimeMillis'] ?? null;
            $autoRenewing     = $googleData['autoRenewing'] ?? false;
            $currency         = $googleData['priceCurrencyCode'] ?? $oldSubscription->currency;

            if (!$expiryTimeMillis) {
                Log::error('expiryTimeMillis missing from Google response');
                return;
            }

            //  Convert milliseconds to Carbon date
            $newExpiryDate = \Carbon\Carbon::createFromTimestampMs($expiryTimeMillis);

            $newPackage = $oldSubscription->package;

            // Find current active subscription
            $activeSubscription = UserSubscription::where('originalTransactionId', $purchaseToken)
                ->where('status', 'active')
                ->latest('id')
                ->first();

            // Decide transaction type
            $transactionType = 2; // renewal

            if ($activeSubscription && $activeSubscription->subscription_id != $newPackage->id) {
                $transactionType = $newPackage->amount > $activeSubscription->amount
                    ? 4 // upgrade
                    : 3; // downgrade
            }

            // Expire all active subscriptions
            UserSubscription::where('originalTransactionId', $purchaseToken)
                ->where('status', 'active')
                ->update([
                    'status' => 'expired',
                    'is_recurring' => false
                ]);

            $newOrderId = 'android_' . time();

            // Create new ACTIVE subscription with correct expiry date
            UserSubscription::create([
                'user_id' => $oldSubscription->user_id,
                'subscription_id' => $newPackage->id,
                'transaction_id' => $newOrderId,
                'originalTransactionId' => $purchaseToken,
                'payment_gateway' => 'android',
                'subscribed_at' => now(),
                'expires_at' => $newExpiryDate,
                'is_recurring' => $autoRenewing,
                'amount' => $newPackage->amount,
                'currency' => $currency,
                'status' => 'active',
                'product_id' => $newPackage->id,
                'transaction_type' => $transactionType
            ]);

            //  Update user entitlement
            $user = User::find($oldSubscription->user_id);
            if ($user) {
                $user->bill_count = $this->getBillCountByProductId($newPackage->product_id);
                $user->save();
            }

            Log::info('Android renewal successful', [
                'purchaseToken' => $purchaseToken,
                'expiresAt' => $newExpiryDate->format('Y-m-d H:i:s'),
                'transactionType' => $transactionType,
                'Updated user bill count' => $user ? $user->bill_count : 'User not found'
            ]);

        } catch (\Exception $e) {

            Log::error('Error handling Android renewal', [
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ]);
        }
    }

    // Process iOS webhook notifications
    private function processIosWebhook($notificationType, $transactionData, $payload)
    {
        try {
            $originalTransactionId = $transactionData['originalTransactionId'];
            $transactionId = $transactionData['transactionId'];
            $productId = $transactionData['productId'];

            // Get the current package
            $currentPackage = SubscriptionPackages::where('product_id', $productId)
                ->where('active', 1)
                ->first();

            if (!$currentPackage) {
                Log::error('iOS webhook: Package not found', ['productId' => $productId]);
                return;
            }

            // Find the current subscription
            $maxAttempts = 10;
            $currentSubscription = null;

            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                $currentSubscription = UserSubscription::where('originalTransactionId', $originalTransactionId)
                    ->whereIn('status', ['active', 'expired'])
                    ->latest()
                    ->first();

                if ($currentSubscription) {
                    break;
                }

                if ($attempt < $maxAttempts) {
                    Log::info("iOS webhook: Subscription not found, attempt {$attempt}/{$maxAttempts}, waiting...", [
                        'originalTransactionId' => $originalTransactionId,
                        'transactionId' => $transactionId,
                        'productId' => $productId
                    ]);
                    sleep(2 * $attempt);
                }
            }

            if (!$currentSubscription) {
                Log::warning('iOS webhook: Subscription not found after all retries', [
                    'originalTransactionId' => $originalTransactionId,
                    'transactionId' => $transactionId,
                    'productId' => $productId,
                    'attempts' => $maxAttempts
                ]);
                return;
            }

            Log::info('Processing iOS webhook', [
                'notificationType' => $notificationType,
                'originalTransactionId' => $originalTransactionId,
                'transactionId' => $transactionId,
                'productId' => $productId,
                'currentPackageId' => $currentSubscription->subscription_id,
                'foundAfterAttempts' => $attempt ?? 1
            ]);

            // Handle different notification types
            switch ($notificationType) {
                case 'DID_RENEW':
                case 'SUBSCRIBED':
                    // Check if this specific transaction already exists
                    $existingRenewal = UserSubscription::where('transaction_id', $transactionId)
                        ->where('user_id', $currentSubscription->user_id)
                        ->first();

                    if ($existingRenewal) {
                        Log::info('iOS webhook: Transaction already processed', [
                            'transactionId' => $transactionId,
                            'subscriptionId' => $existingRenewal->id
                        ]);
                    } else {
                        // Regular renewal (same plan)
                        $this->handleIosRenewal($currentSubscription, $transactionData, $currentPackage, 2);
                    }
                    break;

                case 'DID_CHANGE_RENEWAL_PREF':
                    //  UPGRADE/DOWNGRADE HANDLER
                    $this->handleIosPlanChange($currentSubscription, $transactionData, $payload);
                    break;

                // case 'DID_CHANGE_RENEWAL_STATUS':
                //     $renewalInfo = $payload['data']['signedRenewalInfo'] ?? null;
                //     if ($renewalInfo) {
                //         $renewalParts = explode('.', $renewalInfo);
                //         if (count($renewalParts) === 3) {
                //             $renewalData = json_decode(base64_decode($renewalParts[1]), true);
                //             $autoRenewStatus = $renewalData['autoRenewStatus'] ?? 0;

                //             $currentSubscription->update([
                //                 'is_recurring' => $autoRenewStatus == 1
                //             ]);
                //         }
                //     }
                //     break;
                case 'DID_CHANGE_RENEWAL_STATUS':

                    $renewalInfo = $payload['data']['signedRenewalInfo'] ?? null;

                    if ($renewalInfo) {
                        $renewalParts = explode('.', $renewalInfo);

                        if (count($renewalParts) === 3) {
                            $renewalData = json_decode(base64_decode($renewalParts[1]), true);

                            $autoRenewStatus = (int) ($renewalData['autoRenewStatus'] ?? 1);

                            //  AUTO RENEW OFF → MARK ALL LINKED SUBSCRIPTIONS AS CANCELLED
                            if ($autoRenewStatus === 0) {

                                UserSubscription::where('originalTransactionId', $originalTransactionId)
                                    ->where('status', 'active')
                                    ->update([
                                        'status' => 'cancelled',
                                        'is_recurring' => false,
                                    ]);

                                Log::info('iOS: Auto-renew disabled → subscriptions cancelled', [
                                    'originalTransactionId' => $originalTransactionId
                                ]);
                            }

                            //  AUTO RENEW ON → REACTIVATE (optional)
                            if ($autoRenewStatus === 1) {

                                UserSubscription::where('originalTransactionId', $originalTransactionId)
                                    ->where('status', 'cancelled')
                                    ->update([
                                        'status' => 'active',
                                        'is_recurring' => true,
                                        'cancelled_at' => null
                                    ]);

                                Log::info('iOS: Auto-renew enabled → subscriptions reactivated', [
                                    'originalTransactionId' => $originalTransactionId
                                ]);
                            }
                        }
                    }

                    break;


                case 'EXPIRED':
                    $currentSubscription->update([
                        'status' => 'expired',
                        'is_recurring' => false
                    ]);
                    break;

                case 'DID_FAIL_TO_RENEW':
                    $currentSubscription->update([
                        'is_recurring' => false
                    ]);
                    break;

                case 'REFUND':
                    $currentSubscription->update([
                        'status' => 'revoked',
                        'is_recurring' => false
                    ]);
                    break;

                case 'REVOKE':
                    $currentSubscription->update([
                        'status' => 'revoked',
                        'is_recurring' => false
                    ]);
                    break;
            }

            // Mark webhook as processed
            SubscriptionWebhook::where('originalTransactionId', $originalTransactionId)
                ->where('notification_type', $notificationType)
                ->whereRaw("JSON_EXTRACT(data, '$.transaction.transactionId') = ?", [$transactionId])
                ->whereRaw("JSON_EXTRACT(data, '$.transaction.productId') = ?", [$productId])
                ->where('status', 1)
                ->update(['status' => 2]);

            Log::info('iOS webhook marked as processed', [
                'originalTransactionId' => $originalTransactionId,
                'transactionId' => $transactionId
            ]);
        } catch (\Exception $e) {
            Log::error('Error processing iOS webhook: ' . $e->getMessage(), [
                'originalTransactionId' => $originalTransactionId ?? null,
                'transactionId' => $transactionId ?? null,
                'productId' => $productId ?? null,
                'notificationType' => $notificationType ?? null
            ]);
        }
    }


    private function handleIosPlanChange($currentSubscription, $transactionData, $payload)
    {
        try {
            $subtype = $payload['subtype'] ?? null;

            $signedRenewalInfo = $payload['data']['signedRenewalInfo'] ?? null;
            if (!$signedRenewalInfo) {
                Log::error('iOS plan change: No renewal info found');
                return;
            }

            $renewalParts = explode('.', $signedRenewalInfo);
            if (count($renewalParts) !== 3) {
                Log::error('iOS plan change: Invalid renewal info JWT');
                return;
            }

            $renewalData = json_decode(base64_decode($renewalParts[1]), true);
            if (!$renewalData) {
                Log::error('iOS plan change: Failed to decode renewal info');
                return;
            }

            $currentProductId = $renewalData['productId'] ?? null;
            $futureProductId = $renewalData['autoRenewProductId'] ?? null;
            $autoRenewStatus = $renewalData['autoRenewStatus'] ?? 0;

            if (!$futureProductId) {
                Log::error('iOS plan change: No future product ID found');
                return;
            }

            $futurePackage = SubscriptionPackages::where('product_id', $futureProductId)
                ->where('active', 1)
                ->first();

            if (!$futurePackage) {
                Log::error('iOS plan change: Future package not found', ['futureProductId' => $futureProductId]);
                return;
            }

            $currentPackage = $currentSubscription->package;

            // Determine if upgrade or downgrade by PRICE (not Apple's subtype)
            $isUpgrade = $futurePackage->amount > $currentPackage->amount;
            $isDowngrade = $futurePackage->amount < $currentPackage->amount;

            // Apple's subtype tells us TIMING
            $isImmediate = ($subtype === 'UPGRADE');
            $isDeferred = ($subtype === 'DOWNGRADE');

            $transactionType = $isUpgrade ? 4 : ($isDowngrade ? 3 : 2);

            Log::info('iOS plan change detected', [
                'appleSubtype' => $subtype,
                'appleSubtypeMeaning' => $isImmediate ? 'IMMEDIATE' : 'DEFERRED',
                'actualChangeType' => $isUpgrade ? 'UPGRADE' : ($isDowngrade ? 'DOWNGRADE' : 'SAME'),
                'transactionType' => $transactionType,
                'currentPlan' => $currentPackage->plan_name,
                'futurePlan' => $futurePackage->plan_name,
                'timing' => $isImmediate ? 'NOW' : 'AT_RENEWAL'
            ]);

            $originalTransactionId = $currentSubscription->originalTransactionId;

            if ($isImmediate) {
                // Apply immediately
                Log::info('iOS plan change: IMMEDIATE - applying to all linked accounts');

                $this->handleIosRenewal(
                    $currentSubscription,
                    $transactionData,
                    $futurePackage,
                    $transactionType
                );
            } else {
                // Deferred - schedule for all users
                Log::info('iOS plan change: DEFERRED - scheduling for all linked accounts');

                // Update ALL users with this originalTransactionId
                UserSubscription::where('originalTransactionId', $originalTransactionId)
                    ->where('status', 'active')
                    ->update([
                        'is_recurring' => $autoRenewStatus == 1,
                        'pending_subscription_id' => $futurePackage->id
                    ]);

                Log::info('Plan change scheduled for all linked accounts', [
                    'totalUsersUpdated' => UserSubscription::where('originalTransactionId', $originalTransactionId)
                        ->where('status', 'active')
                        ->count()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Error handling iOS plan change: ' . $e->getMessage());
        }
    }

    private function handleIosRenewal($oldSubscription, $transactionData, $newPackage = null, $transactionType = 2)
    {
        try {
            $package = $newPackage ?? $oldSubscription->package;
            $transactionId = $transactionData['transactionId'];
            $expiresDate = $transactionData['expiresDate'] ?? null;

            if (!$expiresDate) {
                Log::error('iOS renewal: No expiry date in transaction data');
                return;
            }

            $expiryDate = Carbon::createFromTimestampMs($expiresDate);
            $billCount = $this->getBillCountByProductId($package->product_id);
            $originalTransactionId = $oldSubscription->originalTransactionId;

            Log::info('iOS renewal details', [
                'oldPackage' => $oldSubscription->package->plan_name,
                'newPackage' => $package->plan_name,
                'transactionType' => $transactionType,
                'amount' => $package->amount,
                'billCount' => $billCount
            ]);

            // Create new subscription for current user
            $newSubscription = UserSubscription::create([
                'user_id' => $oldSubscription->user_id,
                'subscription_id' => $package->id,
                'transaction_id' => $transactionId,
                'originalTransactionId' => $originalTransactionId,
                'payment_gateway' => 'ios',
                'subscribed_at' => now(),
                'expires_at' => $expiryDate,
                'is_recurring' => true,
                'amount' => $package->amount,
                'currency' => $transactionData['currency'] ?? 'USD',
                'status' => 'active',
                'transaction_type' => $transactionType
            ]);

            $oldSubscription->update(['status' => 'expired']);

            // Update current user's bill_count
            $user = User::find($oldSubscription->user_id);
            if ($user) {
                $user->bill_count = $billCount;
                $user->save();
            }

            //  SYNC TO ALL OTHER USERS with same originalTransactionId
            $this->syncSubscriptionToAllUsers(
                $originalTransactionId,
                $package,
                $expiryDate,
                $oldSubscription->user_id,
                $transactionType
            );

            Log::info('iOS renewal processed successfully for all linked accounts', [
                'transactionId' => $transactionId,
                'transactionType' => $transactionType,
                'oldSubscriptionId' => $oldSubscription->id,
                'newSubscriptionId' => $newSubscription->id,
                'expiresAt' => $expiryDate->format('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            Log::error('Error handling iOS renewal: ' . $e->getMessage());
        }
    }
}

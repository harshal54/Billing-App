<?php

namespace App\Traits;

use App\Models\SubscribedOrgTransaction;
use App\Models\SubscriptionPackages;
use App\Models\User;
use App\Models\UserSubscription;
use Carbon\Carbon;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

trait PurchaseTrait
{
    // Verify Android purchase with Google Play API
    public function verifyAndroidPurchase($packageName, $productId, $purchaseToken, $package, $userId)
    {
        try {
            $accessToken = $this->getGoogleAccessToken();

            if (! $accessToken) {
                return ['status' => false, 'message' => 'Failed to get Google API access token'];
            }

            /**
             *  STEP 0: CANCEL SUBSCRIPTION FOR OLD USERS
             */
            $oldSubscriptions = UserSubscription::where('originalTransactionId', $purchaseToken)
                ->where('user_id', '!=', $userId)
                ->where('status', 'active')
                ->get();

            foreach ($oldSubscriptions as $oldSub) {
                $oldSub->update([
                    'status'       => 'cancelled',
                    'is_recurring' => 0,
                    'expires_at'   => now(),
                ]);

                User::where('id', $oldSub->user_id)->update([
                    'is_subscribed' => 0,
                    'bill_count'    => null
                ]);
            }

            /**
             *  Google API verification
             */
            $apiUrl = "https://www.googleapis.com/androidpublisher/v3/applications/{$packageName}/purchases/subscriptions/{$productId}/tokens/{$purchaseToken}";

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get($apiUrl);

            if (! $response->successful()) {
                Log::error('Google Play API error', [
                    'status' => $response->status(),
                    'body'   => $response->body()
                ]);

                return ['status' => false, 'message' => 'Failed to verify purchase with Google Play'];
            }

            $purchaseData = $response->json();

            $expiryTimeMillis = $purchaseData['expiryTimeMillis'] ?? null;
            $autoRenewing     = $purchaseData['autoRenewing'] ?? false;
            $orderId          = $purchaseData['orderId'] ?? null;

            if (! $expiryTimeMillis) {
                return ['status' => false, 'message' => 'Invalid purchase data'];
            }

            $expiryDate = Carbon::createFromTimestampMs($expiryTimeMillis);
            log::info('Google purchase verified', [
                'userId' => $userId,
                'expiryDate' => $expiryDate,
                'autoRenewing' => $autoRenewing
            ]);

            if ($expiryDate->isPast()) {
                return ['status' => false, 'message' => 'Subscription has expired'];
            }

            /**
             *  Update existing subscription for CURRENT user
             */
            $existingSubscription = UserSubscription::where('originalTransactionId', $purchaseToken)
                ->where('user_id', $userId)
                ->latest()
                ->first();

            if ($existingSubscription) {
                Log::info('Existing subscription found for user, updating it', ['userId' => $userId, 'subscriptionId' => $existingSubscription->id]);
                $existingSubscription->update([
                    'expires_at'   => $expiryDate,
                    'status'       => 'active',
                    'is_recurring' => $autoRenewing,
                ]);

                return [
                    'status'  => true,
                    'message' => 'Subscription updated',
                    'data'    => [
                        'subscription_id' => $existingSubscription->id,
                        'expires_at'      => $expiryDate->format('Y-m-d H:i:s'),
                        'is_recurring'    => $autoRenewing,
                    ],
                ];
            }

            UserSubscription::where('user_id', $userId)
                ->where('status', 'active')
                ->update([
                    'status' => 'expired',
                    'is_recurring' => 0,
                    'expires_at' => now(),
                ]);

            /**
             *  Create subscription for NEW user
             */
            $billCount = $this->getBillCountByProductId($package->product_id);

            $subscription = UserSubscription::create([
                'user_id'               => $userId,
                'subscription_id'       => $package->id,
                'transaction_id'        => $orderId,
                'originalTransactionId' => $purchaseToken,
                'payment_gateway'       => 'android',
                'subscribed_at'         => now(),
                'expires_at'            => $expiryDate,
                'is_recurring'          => $autoRenewing,
                'amount'                => $package->amount,
                'currency'              => $purchaseData['priceCurrencyCode'] ?? 'USD',
                'status'                => 'active',
                'transaction_type'      => 1,
                'product_id'            => $package->id,
            ]);

            User::where('id', $userId)->update([
                'bill_count'    => $billCount,
                'is_subscribed' => 1,
            ]);

            SubscribedOrgTransaction::updateOrCreate(
                ['transactionId' => $purchaseToken, 'user_id' => $userId],
                [
                    'deviceType'      => 'android',
                    'request_payload' => json_encode($purchaseData),
                    'product_id'      => $package->id,
                ]
            );

            return [
                'status'  => true,
                'message' => 'Subscription restored successfully',
                'data'    => [
                    'subscription_id' => $subscription->id,
                    'expires_at'      => $expiryDate->format('Y-m-d H:i:s'),
                    'is_recurring'    => $autoRenewing,
                    'plan_name'       => $package->plan_name,
                    'bill_count'      => $billCount,
                ],
            ];

        } catch (\Exception $e) {
            Log::error('Android restore error: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Error occurred',
                'error'   => $e->getMessage()
            ];
        }
    }


    // Verify iOS purchase (Supports both StoreKit 1 & StoreKit 2)
    public function verifyIosPurchase($receiptData, $productId, $package, $userId)
    {
        try {
            // Check if receiptData is JWT (StoreKit 2) or base64 receipt (StoreKit 1)
            if ($this->isJWT($receiptData)) {
                // StoreKit 2 - Process JWT
                return $this->verifyIosStoreKit2($receiptData, $productId, $package, $userId);
            } else {
                // StoreKit 1 - Use old verifyReceipt API
                return $this->verifyIosStoreKit1($receiptData, $productId, $package, $userId);
            }
        } catch (\Exception $e) {
            Log::error('Error verifying iOS purchase: '.$e->getMessage());

            return ['status' => false, 'message' => 'Error occurred', 'error' => $e->getMessage()];
        }
    }


    public function restoreAndroidPurchase($packageName, $productId, $purchaseToken, $userId)
    {

        $existingTransaction = SubscribedOrgTransaction::where('transactionId', $purchaseToken)
            ->where('user_id', $userId)
            ->first();

        if ($existingTransaction) {

            $subscription = UserSubscription::where('originalTransactionId', $purchaseToken)
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->latest()
                ->first();

            if ($subscription) {
                return [
                    'status' => true,
                    'message' => 'Purchase restored',
                    'data' => [
                        'subscription' => [
                            'id' => $subscription->id,
                            'expires_at' => $subscription->expires_at->format('Y-m-d H:i:s'),
                            'plan_name' => $subscription->package->plan_name,
                        ]
                    ]
                ];
            }
        }

        $package = SubscriptionPackages::where('product_id', $productId)->first();

        if (! $package) {
            return [
                'status' => false,
                'message' => 'Invalid subscription package'
            ];
        }

        return $this->verifyAndroidPurchase(
            $packageName,
            $productId,
            $purchaseToken,
            $package,
            $userId
        );
    }

    public function restoreIosPurchase($receiptData, $userId)
    {
        try {
            if ($this->isJWT($receiptData)) {
                return $this->verifyIosStoreKit2(
                    $receiptData,
                    null,
                    null,
                    $userId,
                    true  //  Mark as restore
                );
            }

            // StoreKit 1 logic
            $sharedSecret = config('services.apple.APPLE_SHARED_SECRET');
            if (! $sharedSecret) {
                return ['status' => false, 'message' => 'Apple shared secret not configured'];
            }

            $result = $this->callAppleVerifyReceipt($receiptData, $sharedSecret, false);

            if (($result['status'] ?? null) === 21007) {
                $result = $this->callAppleVerifyReceipt($receiptData, $sharedSecret, true);
            }

            if (($result['status'] ?? null) !== 0) {
                return [
                    'status' => false,
                    'message' => 'Failed to restore',
                    'error' => $this->getAppleErrorMessage($result['status'] ?? null),
                ];
            }

            $latestReceiptInfo = $result['latest_receipt_info'] ?? [];
            if (empty($latestReceiptInfo)) {
                return ['status' => false, 'message' => 'No active subscription found'];
            }

            $subscriptionInfo = end($latestReceiptInfo);
            $productId = $subscriptionInfo['product_id'] ?? null;

            if (! $productId) {
                return ['status' => false, 'message' => 'Product ID missing in receipt'];
            }

            $package = SubscriptionPackages::where('product_id', $productId)->first();
            if (! $package) {
                return [
                    'status' => false,
                    'message' => 'Subscription active but plan mapping pending',
                ];
            }

            return $this->verifyIosStoreKit1($receiptData, $productId, $package, $userId, true);
        } catch (\Exception $e) {
            Log::error('iOS restore failed', ['error' => $e->getMessage()]);

            return [
                'status' => false,
                'message' => 'Failed to restore subscription',
                'error' => $e->getMessage(),
            ];
        }
    }

    // Get Google OAuth access token
    private function getGoogleAccessToken()
    {
        try {
            $serviceAccountPath = config('services.google.json_file');

            // if (!file_exists($serviceAccountPath)) {
            //     Log::error('Service account file not found');
            //     return null;
            // }

            $serviceAccount = json_decode(file_get_contents(storage_path($serviceAccountPath)), true);
            // print_r($serviceAccount);die; // Debug: Check the path being used

            $now = time();
            $jwtPayload = [
                'iss' => $serviceAccount['client_email'],
                'scope' => 'https://www.googleapis.com/auth/androidpublisher',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ];

            $jwt = JWT::encode($jwtPayload, $serviceAccount['private_key'], 'RS256');

            $response = Http::withOptions([
                'verify' => false,  // DISABLE SSL VERIFICATION
            ])
                ->asForm()
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if ($response->successful()) {
                return $response->json()['access_token'];
            }

            Log::error('Failed to get access token', ['response' => $response->json()]);

            return null;
        } catch (\Exception $e) {
            Log::error('Error getting access token: '.$e->getMessage());

            return null;
        }
    }

    // Call Apple verifyReceipt API
    private function callAppleVerifyReceipt($receiptData, $sharedSecret, $isSandbox = false)
    {
        $url = $isSandbox
            ? 'https://sandbox.itunes.apple.com/verifyReceipt'
            : 'https://buy.itunes.apple.com/verifyReceipt';

        $response = Http::withOptions(['verify' => false])->post($url, [
            'receipt-data' => $receiptData,
            'password' => $sharedSecret,
            'exclude-old-transactions' => false,
        ]);

        return $response->json();
    }

    // Get Apple error message
    private function getAppleErrorMessage($status)
    {
        $errors = [
            21000 => 'Invalid JSON',
            21002 => 'Malformed receipt data',
            21003 => 'Receipt authentication failed',
            21004 => 'Invalid shared secret',
            21005 => 'Server unavailable',
            21006 => 'Receipt valid but expired',
            21007 => 'Sandbox receipt',
            21008 => 'Production receipt',
            21010 => 'Could not authorize',
        ];

        return $errors[$status] ?? 'Unknown error';
    }

    // Check if string is JWT format
    private function isJWT($string)
    {
        return substr($string, 0, 3) === 'eyJ';
    }

    private function getPlanTier($productId)
    {
        $planTiers = [
            'onemonthplan.com' => 1,          // Basic Plan
            'onemonthstandardplan.com' => 2,  // Standard Plan
            'onemonthpremiumplan.com' => 3,   // Premium Plan
        ];

        return $planTiers[$productId] ?? 0;
    }

    private function verifyIosStoreKit2($jwtToken, $productId, $package, $userId, $isRestore = false)
    {
        Log::info('verify using store kit 2', ['isRestore' => $isRestore, 'userId' => $userId]);
        try {
            // ===============================
            //  Decode JWT
            // ===============================
            $parts = explode('.', $jwtToken);
            if (count($parts) !== 3) {
                return ['status' => false, 'message' => 'Invalid JWT format'];
            }

            $payload = json_decode(base64_decode($parts[1]), true);
            if (! $payload) {
                return ['status' => false, 'message' => 'Failed to decode JWT'];
            }

            // ===============================
            //  Extract Apple fields
            // ===============================
            $originalTransactionId = $payload['originalTransactionId'] ?? null;
            $transactionId = $payload['transactionId'] ?? null;
            $expiresDateMs = $payload['expiresDate'] ?? null;
            $bundleId = $payload['bundleId'] ?? null;
            $appleProductId = $payload['productId'] ?? null;
            $currency = $payload['currency'] ?? 'USD';

            if (! $originalTransactionId || ! $transactionId || ! $expiresDateMs || ! $appleProductId) {
                return ['status' => false, 'message' => 'Missing required Apple fields'];
            }

            if ($bundleId !== env('IOS_BUNDLE_ID')) {
                return ['status' => false, 'message' => 'Bundle ID mismatch'];
            }

            // ===============================
            //  SINGLE SOURCE OF TRUTH
            // ===============================
            $package = SubscriptionPackages::where('product_id', $appleProductId)->first();
            if (! $package) {
                return ['status' => false, 'message' => 'Invalid subscription product'];
            }

            $finalAmount = (float) $package->amount;
            $finalCurrency = $currency;
            $expiryDate = Carbon::createFromTimestampMs($expiresDateMs);

            // ===============================
            //  Get CURRENT USER's subscription
            // ===============================
            $currentSub = UserSubscription::where('user_id', $userId)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->latest('expires_at')
                ->first();

            $transactionType = 1;
            $messageText = 'Subscription created';

            // ===============================
            //  RENEWAL (same product)
            // ===============================
            if ($currentSub && $currentSub->subscription_id === $package->id) {

                //  APPLY DOWNGRADE ON RENEWAL
                if ($currentSub->pending_subscription_id) {
                    Log::info('Applying pending downgrade for user', ['userId' => $userId]);

                    $newPackage = SubscriptionPackages::find($currentSub->pending_subscription_id);

                    if ($newPackage) {
                        $currentSub->update([
                            'status' => 'expired',
                            'is_recurring' => false,
                        ]);

                        $currentSub = UserSubscription::create([
                            'user_id' => $userId,
                            'subscription_id' => $newPackage->id,
                            'transaction_id' => $transactionId,
                            'originalTransactionId' => $originalTransactionId,
                            'payment_gateway' => 'ios',
                            'subscribed_at' => now(),
                            'expires_at' => $expiryDate,
                            'is_recurring' => true,
                            'amount' => (float) $newPackage->amount,
                            'currency' => $finalCurrency,
                            'status' => 'active',
                            'transaction_type' => 3,
                            'pending_subscription_id' => null,
                        ]);

                        $billCount = $this->getBillCountByProductId($newPackage->product_id);

                        User::where('id', $userId)->update([
                            'bill_count' => $billCount,
                            'is_subscribed' => 1,
                        ]);

                        // UPDATE ALL OTHER USERS with same originalTransactionId
                        $this->syncSubscriptionToAllUsers($originalTransactionId, $newPackage, $expiryDate, $userId, 3);

                        return [
                            'status' => true,
                            'message' => 'Subscription downgraded successfully for all linked accounts',
                            'data' => [
                                'plan_name' => $newPackage->plan_name,
                                'bill_count' => $billCount,
                                'amount' => $newPackage->amount,
                                'transaction_type' => 'downgrade',
                            ],
                        ];
                    }
                }

                // Normal renewal
                $transactionType = 2;
                $messageText = 'Subscription renewed';

                $currentSub->update([
                    'expires_at' => $expiryDate,
                    'transaction_id' => $transactionId,
                    'amount' => $finalAmount,
                    'currency' => $finalCurrency,
                    'transaction_type' => $transactionType,
                    'subscription_id' => $package->id,
                ]);

                //  UPDATE ALL OTHER USERS
                $this->syncSubscriptionToAllUsers($originalTransactionId, $package, $expiryDate, $userId, 2);
            }

            // ===============================
            //  UPGRADE / DOWNGRADE
            // ===============================
            elseif ($currentSub) {

                $oldPackage = SubscriptionPackages::find($currentSub->subscription_id);
                $oldTier = $this->getPlanTier($oldPackage->product_id);
                $newTier = $this->getPlanTier($package->product_id);

                //  UPGRADE (immediate)
                if ($newTier > $oldTier) {
                    Log::info('Upgrade detected for user', ['userId' => $userId]);

                    $transactionType = 4;
                    $messageText = 'Subscription upgraded';

                    $currentSub->update([
                        'status' => 'expired',
                        'is_recurring' => false,
                    ]);

                    $currentSub = UserSubscription::create([
                        'user_id' => $userId,
                        'subscription_id' => $package->id,
                        'transaction_id' => $transactionId,
                        'originalTransactionId' => $originalTransactionId,
                        'payment_gateway' => 'ios',
                        'subscribed_at' => now(),
                        'expires_at' => $expiryDate,
                        'is_recurring' => true,
                        'amount' => $finalAmount,
                        'currency' => $finalCurrency,
                        'status' => 'active',
                        'transaction_type' => $transactionType,
                    ]);

                    // UPGRADE ALL OTHER USERS
                    $this->syncSubscriptionToAllUsers($originalTransactionId, $package, $expiryDate, $userId, 4);
                }

                // DOWNGRADE (scheduled for next renewal)
                elseif ($newTier < $oldTier) {
                    Log::info('Downgrade scheduled for user', ['userId' => $userId]);

                    $currentSub->update([
                        'pending_subscription_id' => $package->id,
                    ]);

                    // SCHEDULE DOWNGRADE FOR ALL OTHER USERS
                    UserSubscription::where('originalTransactionId', $originalTransactionId)
                        ->where('user_id', '!=', $userId)
                        ->where('status', 'active')
                        ->update([
                            'pending_subscription_id' => $package->id,
                        ]);

                    return [
                        'status' => true,
                        'message' => 'Downgrade scheduled for next renewal (all linked accounts)',
                        'data' => [
                            'current_plan' => $oldPackage->plan_name,
                            'downgrade_to' => $package->plan_name,
                            'effective_at' => $currentSub->expires_at->format('Y-m-d H:i:s'),
                        ],
                    ];
                }
            }

            // ===============================
            // FIRST PURCHASE or RESTORE
            // ===============================
            if (! $currentSub) {
                Log::info($isRestore ? 'Restore: Creating subscription for new user' : 'First purchase');

                $currentSub = UserSubscription::create([
                    'user_id' => $userId,
                    'subscription_id' => $package->id,
                    'transaction_id' => $transactionId,
                    'originalTransactionId' => $originalTransactionId,
                    'payment_gateway' => 'ios',
                    'subscribed_at' => now(),
                    'expires_at' => $expiryDate,
                    'is_recurring' => true,
                    'amount' => $finalAmount,
                    'currency' => $finalCurrency,
                    'status' => 'active',
                    'transaction_type' => 1,
                ]);

                if ($isRestore) {
                    $messageText = 'Subscription restored successfully';
                }
            }

            // ===============================
            //  FINAL USER UPDATE
            // ===============================
            $billCount = $this->getBillCountByProductId($package->product_id);

            User::where('id', $userId)->update([
                'bill_count' => $billCount,
                'is_subscribed' => 1,
            ]);

            return [
                'status' => true,
                'message' => $messageText,
                'data' => [
                    'subscription_id' => $currentSub->id,
                    'plan_name' => $package->plan_name,
                    'expires_at' => $expiryDate->format('Y-m-d H:i:s'),
                    'amount' => $finalAmount,
                    'bill_count' => $billCount,
                    'transaction_type' => match ($transactionType) {
                        2 => 'renewal',
                        3 => 'downgrade',
                        4 => 'upgrade',
                        default => 'purchase'
                    },
                ],
            ];
        } catch (\Exception $e) {
            Log::error('StoreKit2 error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ['status' => false, 'message' => 'Error processing subscription'];
        }
    }

    private function syncSubscriptionToAllUsers($originalTransactionId, $package, $expiryDate, $excludeUserId, $transactionType)
    {
        try {
            Log::info('Syncing subscription to all linked users', [
                'originalTransactionId' => $originalTransactionId,
                'newPackage' => $package->plan_name,
                'excludeUserId' => $excludeUserId,
            ]);

            // Get all users with this originalTransactionId (except current user)
            $otherUsers = UserSubscription::where('originalTransactionId', $originalTransactionId)
                ->where('user_id', '!=', $excludeUserId)
                ->where('status', 'active')
                ->get()
                ->unique('user_id');

            $billCount = $this->getBillCountByProductId($package->product_id);

            foreach ($otherUsers as $otherUserSub) {
                $otherUserId = $otherUserSub->user_id;

                Log::info('Updating subscription for linked user', [
                    'userId' => $otherUserId,
                    'newPlan' => $package->plan_name,
                ]);

                // Expire old subscription
                UserSubscription::where('user_id', $otherUserId)
                    ->where('status', 'active')
                    ->update([
                        'status' => 'expired',
                        'is_recurring' => false,
                    ]);

                // Create new subscription with same details
                UserSubscription::create([
                    'user_id' => $otherUserId,
                    'subscription_id' => $package->id,
                    'transaction_id' => $otherUserSub->transaction_id,
                    'originalTransactionId' => $originalTransactionId,
                    'payment_gateway' => $otherUserSub->payment_gateway, // Keep original gateway (ios/android)
                    'subscribed_at' => now(),
                    'expires_at' => $expiryDate,
                    'is_recurring' => true,
                    'amount' => (float) $package->amount,
                    'currency' => $otherUserSub->currency,
                    'status' => 'active',
                    'transaction_type' => $transactionType,
                ]);

                // Update user's bill_count
                User::where('id', $otherUserId)->update([
                    'bill_count' => $billCount,
                    'is_subscribed' => 1,
                ]);
            }

            Log::info('Successfully synced to all linked users', [
                'totalUsersUpdated' => $otherUsers->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error syncing to other users', [
                'error' => $e->getMessage(),
                'originalTransactionId' => $originalTransactionId,
            ]);
        }
    }

    private function getBillCountByProductId($productId)
    {
        $billCountMap = [
            'onemonthplan.com' => 30,
            'onemonthstandardplan.com' => 100,
            'onemonthpremiumplan.com' => 999999999,

            // 'onemonthplan.com' => 3,
            // 'onemonthstandardplan.com' => 4,
            // 'onemonthpremiumplan.com' => 5,
        ];

        return $billCountMap[$productId] ?? 0; // Default to 0 if product ID not found
    }

    // Verify iOS StoreKit 1 (Old receipt format)
    private function verifyIosStoreKit1($receiptData, $productId, $package, $userId)
    {
        try {
            $sharedSecret = config('services.apple.APPLE_SHARED_SECRET');
            if (! $sharedSecret) {
                return ['status' => false, 'message' => 'Apple shared secret not configured'];
            }

            $result = $this->callAppleVerifyReceipt($receiptData, $sharedSecret, false);

            if ($result['status'] === 21007) {
                $result = $this->callAppleVerifyReceipt($receiptData, $sharedSecret, true);
            }

            if ($result['status'] !== 0) {
                Log::error('Apple verification failed', ['result' => $result]);

                return ['status' => false, 'message' => 'Failed to verify receipt', 'error' => $this->getAppleErrorMessage($result['status'])];
            }

            $latestReceiptInfo = $result['latest_receipt_info'] ?? [];
            if (empty($latestReceiptInfo)) {
                return ['status' => false, 'message' => 'No subscription found'];
            }

            $subscriptionInfo = end($latestReceiptInfo);
            $originalTransactionId = $subscriptionInfo['original_transaction_id'] ?? null;
            $transactionId = $subscriptionInfo['transaction_id'] ?? null;
            $expiresDateMs = $subscriptionInfo['expires_date_ms'] ?? null;
            $autoRenewStatus = $result['auto_renew_status'] ?? false;

            if (! $originalTransactionId || ! $expiresDateMs) {
                return ['status' => false, 'message' => 'Invalid receipt data'];
            }

            $expiryDate = Carbon::createFromTimestampMs($expiresDateMs);

            if ($expiryDate->isPast()) {
                return ['status' => false, 'message' => 'Subscription has expired'];
            }

            $existingSubscription = UserSubscription::where('originalTransactionId', $originalTransactionId)
                ->where('user_id', $userId)
                ->latest()
                ->first();

            if ($existingSubscription) {
                $existingSubscription->update([
                    'expires_at' => $expiryDate,
                    'status' => 'active',
                    'is_recurring' => $autoRenewStatus,
                ]);

                return [
                    'status' => true,
                    'message' => 'Subscription updated',
                    'data' => [
                        'subscription_id' => $existingSubscription->id,
                        'expires_at' => $expiryDate->format('Y-m-d H:i:s'),
                        'is_recurring' => $autoRenewStatus,
                    ],
                ];
            }

            $subscription = UserSubscription::create([
                'user_id' => $userId,
                'subscription_id' => $package->id,
                'transaction_id' => $transactionId,
                'originalTransactionId' => $originalTransactionId,
                'payment_gateway' => 'ios',
                'subscribed_at' => now(),
                'expires_at' => $expiryDate,
                'is_recurring' => $autoRenewStatus,
                'amount' => $package->amount,
                'currency' => 'USD',
                'status' => 'active',
                'transaction_type' => 1,
            ]);

            SubscribedOrgTransaction::updateOrCreate(
                ['transactionId' => $originalTransactionId, 'user_id' => $userId],
                ['deviceType' => 'ios', 'request_payload' => json_encode($result), 'product_id' => $productId]
            );

            return [
                'status' => true,
                'message' => 'Subscription created successfully',
                'data' => [
                    'subscription_id' => $subscription->id,
                    'expires_at' => $expiryDate->format('Y-m-d H:i:s'),
                    'is_recurring' => $autoRenewStatus,
                    'plan_name' => $package->plan_name,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('Error verifying StoreKit 1: '.$e->getMessage());

            return ['status' => false, 'message' => 'Error occurred', 'error' => $e->getMessage()];
        }
    }

    /**
     * Cancel subscription directly with Google Play API
     *
     * @param UserSubscription $subscription
     * @return array
     */
    private function cancelGooglePlaySubscription($subscription)
    {
        try {
            // Get Google OAuth token
            $accessToken = $this->getGoogleAccessToken();

            if (!$accessToken) {
                return [
                    'status' => false,
                    'message' => 'Failed to get Google API access token'
                ];
            }

            $package = SubscriptionPackages::find($subscription->subscription_id);


            Log::info('Fetched subscription package for cancellation', [
                'subscription_id' => $subscription->id,
                'package_id' => $subscription->subscription_id,
                'package_found' => $package ? 'yes' : 'no'
            ]);

            if (!$package) {
                Log::error('Package not found in database', [
                    'subscription_id' => $subscription->id,
                    'looking_for_package_id' => $subscription->subscription_id
                ]);

                return [
                    'status' => false,
                    'message' => 'Subscription package not found'
                ];
            }

            $packageName = config('services.google.package_name');
            $productId = $package->product_id;
            $purchaseToken = $subscription->originalTransactionId;

            Log::info('Attempting to cancel Google Play subscription', [
                'package_name' => $packageName,
                'product_id' => $productId,
                'purchase_token' => substr($purchaseToken, 0, 20) . '...',
                'subscription_id' => $subscription->id,
                'plan_name' => $package->plan_name ?? 'N/A'
            ]);

            /**
             * Google Play Developer API - Cancel Subscription
             */
            $apiUrl = "https://androidpublisher.googleapis.com/androidpublisher/v3/applications/{$packageName}/purchases/subscriptions/{$productId}/tokens/{$purchaseToken}:cancel";

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->post($apiUrl);

            // Check if successful
            if ($response->successful()) {
                Log::info('Google Play subscription cancelled successfully', [
                    'subscription_id' => $subscription->id,
                    'user_id' => $subscription->user_id,
                    'product_id' => $productId,
                    'response_status' => $response->status()
                ]);

                return [
                    'status' => true,
                    'message' => 'Subscription cancelled with Google Play successfully'
                ];
            }

            // Handle API errors
            $errorBody = $response->json();
            $errorMessage = $errorBody['error']['message'] ?? 'Unknown error';
            $errorCode = $errorBody['error']['code'] ?? $response->status();

            Log::error('Google Play cancel API error', [
                'status_code' => $response->status(),
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
                'full_response' => $errorBody,
                'subscription_id' => $subscription->id,
                'product_id' => $productId
            ]);

            return [
                'status' => false,
                'message' => "Google Play API Error: {$errorMessage} (Code: {$errorCode})"
            ];

        } catch (\Exception $e) {
            Log::error('Exception while cancelling Google Play subscription', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'subscription_id' => $subscription->id ?? null
            ]);

            return [
                'status' => false,
                'message' => 'Exception: ' . $e->getMessage()
            ];
        }
    }
}

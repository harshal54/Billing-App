<?php

use App\Http\Controllers\api\v2\ApiAuthController;
use App\Http\Controllers\api\v1\BillingController;
use App\Http\Controllers\api\v1\CountriesController;
use App\Http\Controllers\api\v1\FAQController;
use App\Http\Controllers\api\v1\GeminiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\v1\NotificationController;
use App\Http\Controllers\api\v1\PatientController;
use App\Http\Controllers\api\v1\SubscriptionController;
use App\Http\Controllers\api\v1\GetAllData;
use App\Http\Controllers\api\v1\OnlineOfflineController;
use App\Http\Controllers\CategoryServicesController;
use App\Http\Controllers\FavouriteController;
use App\Http\Middleware\CheckUserStatus;

/*********************
 * API Routes for v2 *
 *********************/
Route::post('checkEmail', [ApiAuthController::class, 'checkEmail']);
Route::controller(ApiAuthController::class)->group(function () {
    Route::post('/login', 'login')->middleware('check.user.status');
    Route::post('signup', 'signup');
    Route::post('send-otp', 'sendOtpVerification')->middleware('throttle:otp_limit');
    Route::post('verify-otp', 'verifyOtp');
    // Route::post('reset-password', 'resetPassword');
    Route::post('forgot-password', 'forgotPassword');
    // Route::get('/reset-password', 'showResetForm')->name('password.reset');
    // Route::post('/reset-password', 'submitResetForm')->name('password.update');
});

Route::get('user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum', 'check.user.status');

Route::middleware(['auth:sanctum', 'check.user.status'])
    ->group(function () {
        Route::prefix('auth')
            ->controller(ApiAuthController::class)
            ->group(function () {
                Route::get('profile', 'profile');
                Route::post('updateProfile', 'updateProfile');
                Route::post('setup-profile', 'setupProfile');
                Route::post('/change-password', 'changePassword');
                Route::post('/change-password', 'changePassword');
                Route::post('/logout', 'logout');
                Route::delete('/delete-user', 'deleteUser');
                Route::get('get-designations', 'getRole');
            });
    });


Route::middleware(['auth:sanctum', 'check.user.status'])
    ->group(function () {
        Route::prefix('auth')
            ->controller(FAQController::class)
            ->group(function () {
                Route::get('show-faqs', 'showFAQ');
            });
    });



Route::middleware(['auth:sanctum'])
    ->group(function () {
        Route::prefix('auth')
            ->controller(PatientController::class)
            ->group(function () {
                Route::post('add-patient', 'addPatient');
            });
    });

Route::middleware(['auth:sanctum', 'check.user.status'])
    ->group(function () {

        Route::prefix('auth')
            ->controller(CategoryServicesController::class)
            ->group(function () {

                Route::post('get-category', 'showCategoryServices')
                    ->middleware('check.user.subscribe');

                Route::post('get-services', 'getServices')->middleware('check.user.subscribe');
                Route::post('add-to-cart', 'addToCart');
                Route::post('get-cart', 'getCart');
                Route::post('remove-from-cart', 'removeFromCart');
                Route::post('delete-cart', 'deleteCart');
                Route::get('get-patients', 'getPatients');
                Route::get('add-favourite', 'addFavourite');
            });
    });

Route::middleware(['auth:sanctum', 'check.user.status'])->group(function () {
    Route::prefix('auth')->controller(FavouriteController::class)->group(function () {
        Route::post('favourite/add', 'addFavourite');
        Route::get('favourites', 'getFavourites');
        Route::post('favourite/remove', 'removeFavourite');
        Route::post('favourite/toggle', 'toggleFavourite');
    });
});

Route::post('/data/push', [OnlineOfflineController::class, 'push'])->middleware(['auth:sanctum']);
Route::post('/data/pull', [OnlineOfflineController::class, 'pull'])->middleware(['auth:sanctum']);

Route::middleware(['auth:sanctum', 'check.user.status'])->group(function () {
    Route::prefix('auth')->controller(BillingController::class)->group(function () {
        Route::post('billing/add', 'createBilling')->middleware('check.user.subscribe');
        Route::post('billing/history', 'billingHistory');
        Route::post('billing/summary', 'billingSummary');
        Route::post('billing/resend-email', 'resendBillingEmail');
    });
});


Route::middleware('auth:sanctum')->post('/get-all-data', [GetAllData::class, 'getAllData']);


Route::controller(SubscriptionController::class)->group(function () {
    Route::get('subscription-packages', 'getSubscriptionPackages');
    Route::post('subscription/android-webhook', 'handleAndroidWebhook');
    Route::post('subscription/ios-webhook', 'handleIosWebhook');
});

Route::middleware(['auth:sanctum', 'check.user.status'])->group(function () {
    Route::prefix('auth')->controller(SubscriptionController::class)->group(function () {
        Route::post('verify-purchase', 'verifyPurchase');
        Route::get('my-subscription', 'getMySubscription');
        Route::get('subscription-history', 'getSubscriptionHistory');
        Route::post('cancel-subscription', 'cancelSubscription');
        Route::post('restore-purchase', 'restorePurchase');
    });
});

Route::middleware(['auth:sanctum', 'check.user.status'])->group(function () {
    Route::prefix('auth')->controller(GeminiController::class)->group(function () {
        Route::get('gemini-key', 'getKey');
        Route::post('gemini-response', 'geminiResponse');
    });
});
Route::get('/patients/decrypted', [ApiAuthController::class, 'getDecryptedPatients']);

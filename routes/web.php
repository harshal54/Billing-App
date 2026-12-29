<?php

use App\Http\Controllers\admin\AdminAuthController;
use App\Http\Controllers\admin\AdminUserController;
use App\Http\Controllers\admin\AdminDashboardController;
use App\Http\Controllers\admin\TransactionController;
use App\Http\Controllers\ResetPasswordController;
use App\Mail\ForgotPasswordMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\v1\ApiAuthController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\ServiceManagementController;
use Barryvdh\DomPDF\Facade\Pdf;

Route::get('/', function () {
    return view('marketing_website.index');
});

Route::get('/admin{slash?}', function () {
    return redirect('/admin/login');
})->where('slash', '\/?');

Route::get('/privacy-policy', function () {
    return view('privacy_policy');
});

Route::get('/terms&condition', function () {
    return view('terms_condition');
});

Route::get('/email', function () {
    $otp = '123456';
    $name = 'test';
    return new ForgotPasswordMail($otp, $name);
});

Route::get('/thankyou', function () {
    return view('thankyou');
})->name('thankyou');

Route::get('/clear-cache', function () {
    Artisan::call('optimize:clear');
    return response()->json(['message' => 'Application cache cleared']);
});

Route::controller(ApiAuthController::class)->group(function () {
    Route::get('/reset-password', 'showResetForm');
    Route::post('/reset-password',  'reset')->name('password.update');
});
// ---------------------------------- ADMIN ----------------------------------------------

Route::prefix('admin')->name('admin.')->middleware(['guest:admin','prevent-back-history'])->group(function () {

    Route::view('/login', 'admin.auth.login')->name('login');
    Route::view('/forgot-password', 'admin.auth.forgot-password')->name('forgotPassword');
    Route::controller(AdminAuthController::class)->group(function () {
        Route::post('login', 'loginAuth')->name('loginAuth');
        Route::get('/otp-verify', 'otpForm')->name('otpForm');
        Route::post('otp-verify', 'verifyOtp')->name('verifyOtp');
        Route::post('resend-otp', 'resendOtp')->name('resendOtp');

        Route::post('/forgot-password', 'sendResetToken')->name('sendResetToken');
        Route::post('/password/reset', 'passwordReset')->name('passwordReset');
        Route::get('/password/reset/{token}', 'showResetForm')->name('showResetForm');
        Route::post('/password/reset/{token}', 'resetPassword')->name('resetPassword');
    });
});

Route::prefix('admin')->name('admin.')->middleware(['auth:admin','prevent-back-history'])->group(function () {
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::view('/profile', 'admin.profile.index')->name('getProfile');
    Route::post('/update-profile', [AdminDashboardController::class, 'updateProfile'])->name('updateProfile');

    Route::controller(AdminDashboardController::class)->group(function () {
        Route::post('update-status',  'updateStatus')->name('updateStatus'); //ACTIVE INACTIVE
        Route::view('/change-password', 'admin.change-password.index')->name('changePassword');
        Route::post('/change-password', 'changePassword')->name('changePassword');
    });

    Route::prefix('users')->controller(AdminUserController::class)->group(function () {
        Route::get('index', 'index')->name('userIndex');
        Route::get('ajax', 'datatable')->name('datatable');
        Route::get('add', 'userAdd')->name('userAdd');
        Route::post('add', 'userSave')->name('userSave');
        Route::get('edit/{userId}', 'userEdit')->name('userEdit');
        Route::post('update/{userId}', 'userUpdate')->name('userUpdate');
        Route::post('admin/user/destroy', 'userDestroy')->name('userDestroy');
        Route::post('admin/check-email', 'checkEmail')->name('checkEmail');
        Route::post('admin/check-phone', 'checkPhone')->name('checkPhone');
    });

    Route::prefix('service-category')->controller(ServiceCategoryController::class)->group(function () {
        Route::get('/datatable', 'datatable')->name('serviceCategory.datatable');
        Route::get('index', 'index')->name('serviceCategoryIndex');
        Route::post('toggle-status', 'toggleStatus')->name('serviceCategory.toggleStatus');
        Route::get('/edit/{id}', 'edit')->name('serviceCategory.edit');
        Route::post('/update/{id}', 'update')->name('serviceCategory.update');
        Route::get('/add', 'add')->name('serviceCategory.add');
        Route::post('/store', 'store')->name('serviceCategory.store');
        Route::get('/get-category', 'getCategory')->name('serviceCategory.getCategory');
        Route::post('/check-name/{id?}', 'check_name')->name('serviceCategory.check-name');
        Route::get('/get-tree-data', 'getTreeData')->name('serviceCategory.getTreeData');
        Route::delete('/delete/{id}', 'destroy')->name('serviceCategory.destroy');
    });

    Route::prefix('service-management')->controller(ServiceManagementController::class)->group(function () {
        Route::get('/datatable', 'datatable')->name('serviceManagement.datatable');
        Route::get('index', 'index')->name('serviceManagementIndex');
        Route::post('toggle-status', 'toggleStatus')->name('serviceManagement.toggleStatus');
        Route::get('/edit/{id}', 'edit')->name('serviceManagement.edit');
        Route::post('/update/{id}', 'update')->name('serviceManagement.update');
        Route::get('/add', 'add')->name('serviceManagement.add');
        Route::post('/store', 'store')->name('serviceManagement.store');
        Route::get('/get-category', 'getCategory')->name('serviceManagement.getCategory');
        Route::post('/check-name/{id?}', 'check_name')->name('serviceManagement.check-name');
        Route::get('/get-tree-data', 'getTreeData')->name('serviceManagement.getTreeData');
        Route::delete('/delete/{id}', 'destroy')->name('serviceManagement.destroy');
    });


    Route::prefix('transaction-history')->controller(TransactionController::class)->group(function () {
        Route::get('/', 'index')->name('transaction.index');
        Route::get('/datatable', 'datatable')->name('transaction.datatable');
        Route::get('/view/{id}', 'view')->name('transaction.view');
    });



    Route::get('/reset-password', [ResetPasswordController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [ResetPasswordController::class, 'submitResetForm'])
        ->name('password.update');
});


Route::get('/pdf', function () {
    return view('emails.billing-pdf');
});

Route::get('/pdf/download', function () {
    $pdf = Pdf::loadView('emails.billing-pdf');

    return $pdf->download('billing.pdf');
});

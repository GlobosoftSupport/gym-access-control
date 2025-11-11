<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::get('/', function () {
    return redirect()->route('admin.login');
});

Route::get('/webhook-test', function () {
    return view('webhook-test');
});

Route::get('/dahua-test', function () {
    return view('dahua-test');
});

// MindBody -> SkipCash test page
Route::get('/test/mindbody', [\App\Http\Controllers\TestController::class, 'mindbodyForm']);
Route::post('/test/mindbody/send', [\App\Http\Controllers\TestController::class, 'sendMindbodyRequest']);

/*
|--------------------------------------------------------------------------
| Admin Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    
    // Authentication routes (not protected)
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');
    
    // Protected admin routes
    Route::middleware('admin')->group(function () {
        
        // Admin Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        
        // User Management
        Route::get('/users', [DashboardController::class, 'users'])->name('users.index');
        Route::get('/users/create', [DashboardController::class, 'createUser'])->name('users.create');
        Route::post('/users', [DashboardController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{user}', [DashboardController::class, 'showUser'])->name('users.show');
        Route::get('/users/{user}/edit', [DashboardController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{user}', [DashboardController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [DashboardController::class, 'destroyUser'])->name('users.destroy');
        Route::post('/users/{user}/status', [DashboardController::class, 'updateUserStatus'])->name('users.status');
        
        // Add Payment
        Route::get('/payments/create', [DashboardController::class, 'createPayment'])->name('payments.create');
        Route::post('/payments', [DashboardController::class, 'storePayment'])->name('payments.store');
        
        // Access Logs
        Route::get('/access-logs', [DashboardController::class, 'accessLogs'])->name('access-logs.index');
        
        // Payment Management
        Route::get('/payments', [DashboardController::class, 'payments'])->name('payments.index');
        Route::get('/payments/{payment}', [DashboardController::class, 'showPayment'])->name('payments.show');
        Route::post('/payments/{payment}/sync-mindbody', [DashboardController::class, 'syncPaymentToMindBody'])->name('payments.sync-mindbody');
        Route::post('/payments/sync-all-mindbody', [DashboardController::class, 'syncAllPaymentsToMindBody'])->name('payments.sync-all-mindbody');
        Route::post('/payments/{payment}/refund', [DashboardController::class, 'refundPayment'])->name('payments.refund');
        
        // Subscriptions
        Route::get('/subscriptions', [DashboardController::class, 'subscriptions'])->name('subscriptions.index');
        
        // Payments
        Route::get('/payments', [DashboardController::class, 'payments'])->name('payments.index');
        
        // Reports
        Route::get('/reports', [DashboardController::class, 'reports'])->name('reports.index');
        
        // Settings
        Route::get('/settings', [DashboardController::class, 'settings'])->name('settings.index');
        
    });
});

/*
|--------------------------------------------------------------------------
| Payment Routes
|--------------------------------------------------------------------------
*/


Route::prefix('payment')->name('payment.')->group(function () {
    // SkipCash payment pages
    Route::get('/skipcash/{payment}', [PaymentController::class, 'skipcash'])->name('skipcash');
    // Payment success/failure pages
    Route::get('/success/{payment}', [PaymentController::class, 'success'])->name('success');
    Route::get('/failure/{payment}', [PaymentController::class, 'failure'])->name('failure');
    // AJAX: Send SkipCash payment link to user
    Route::post('/send-link/{user}', [PaymentController::class, 'sendSkipCashLink'])->name('send-link');
});

<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/webhook-test', function () {
    return view('webhook-test');
});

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
    
    // Protected admin routes
    Route::middleware('admin')->group(function () {
        
        // Admin Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        
        // User Management
        Route::get('/users', [DashboardController::class, 'users'])->name('users.index');
        Route::get('/users/{user}', [DashboardController::class, 'showUser'])->name('users.show');
        
        // Access Logs
        Route::get('/access-logs', [DashboardController::class, 'accessLogs'])->name('access-logs.index');
        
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
    Route::get('/skipcash/{payment}', function ($paymentId) {
        return view('payment.skipcash', compact('paymentId'));
    })->name('skipcash');
    
    // Payment success/failure pages
    Route::get('/success/{payment}', function ($paymentId) {
        return view('payment.success', compact('paymentId'));
    })->name('success');
    
    Route::get('/failure/{payment}', function ($paymentId) {
        return view('payment.failure', compact('paymentId'));
    })->name('failure');
});

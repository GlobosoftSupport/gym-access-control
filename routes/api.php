<?php

use App\Http\Controllers\Api\AccessController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\DahuaWebhookController;
use App\Http\Middleware\GymAccessMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| Gym Access Control API Routes
|--------------------------------------------------------------------------
*/

// Public API routes (no authentication required for device access)
Route::prefix('v1')->group(function () {
    
    // Access Control Routes
    Route::post('/access/punch', [AccessController::class, 'punchInOut'])
        ->name('api.access.punch');
    
    Route::get('/access/check', [AccessController::class, 'checkAccess'])
        ->name('api.access.check');
    
    Route::get('/access/history/{userId}', [AccessController::class, 'accessHistory'])
        ->name('api.access.history');

    // Webhook Routes
    Route::prefix('webhooks')->group(function () {
        // Dahua face recognition webhook (dedicated controller)
        Route::post('/dahua/face-recognition', [DahuaWebhookController::class, 'handleFaceRecognition'])
            ->name('api.webhooks.dahua.face');
        
        // Dahua face recognition webhook (legacy format)
        Route::post('/dahua', [WebhookController::class, 'dahuaWebhook'])
            ->name('api.webhooks.dahua');
        
        // OpenPath access control webhook
        Route::post('/openpath', [WebhookController::class, 'openPathWebhook'])
            ->name('api.webhooks.openpath');
        
        // SkipCash payment webhook
        Route::post('/skipcash', [WebhookController::class, 'skipCashWebhook'])
            ->name('api.webhooks.skipcash');

                // MindBody -> create a SkipCash payment and record response back in MindBody
                Route::post('/mindbody/payment-request', function (Request $request) {
                        // The middleware handles the request and returns the final response.
                        return response()->json(['status' => 'processed-by-middleware']);
                })->middleware(\App\Http\Middleware\SyncMindBodyToSkipCash::class)
                    ->name('api.webhooks.mindbody.payment_request');
        
        // Health check endpoint
        Route::get('/health', [WebhookController::class, 'healthCheck'])
            ->name('api.webhooks.health');
    });

    // Test Routes (for development/integration testing)
    Route::prefix('test')->group(function () {
        Route::post('/dahua-integration', [WebhookController::class, 'testDahuaIntegration'])
            ->name('api.test.dahua');
        
        Route::post('/openpath-webhook', [WebhookController::class, 'testOpenPathWebhook'])
            ->name('api.test.openpath');
    });
});

/*
|--------------------------------------------------------------------------
| Protected API Routes (Require Authentication)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    
    // User Management
    Route::apiResource('users', \App\Http\Controllers\Api\UserController::class);
    
    // Subscription Management
    Route::prefix('subscriptions')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\SubscriptionController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\SubscriptionController::class, 'store']);
        Route::get('/{subscription}', [\App\Http\Controllers\Api\SubscriptionController::class, 'show']);
        Route::put('/{subscription}', [\App\Http\Controllers\Api\SubscriptionController::class, 'update']);
        Route::delete('/{subscription}', [\App\Http\Controllers\Api\SubscriptionController::class, 'destroy']);
        Route::post('/{subscription}/extend', [\App\Http\Controllers\Api\SubscriptionController::class, 'extend']);
        Route::post('/{subscription}/cancel', [\App\Http\Controllers\Api\SubscriptionController::class, 'cancel']);
    });
    
    // Payment Management
    Route::prefix('payments')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\PaymentController::class, 'index']);
        Route::get('/{payment}', [\App\Http\Controllers\Api\PaymentController::class, 'show']);
        Route::post('/{payment}/refund', [\App\Http\Controllers\Api\PaymentController::class, 'refund']);
    });
    
    // Access Logs
    Route::prefix('access-logs')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\AccessLogController::class, 'index']);
        Route::get('/{accessLog}', [\App\Http\Controllers\Api\AccessLogController::class, 'show']);
        Route::get('/export/{format}', [\App\Http\Controllers\Api\AccessLogController::class, 'export']);
    });
    
    // Device Management
    Route::prefix('devices')->group(function () {
        // OpenPath devices
        Route::get('/openpath', [\App\Http\Controllers\Api\DeviceController::class, 'openPathDevices']);
        Route::post('/openpath/sync', [\App\Http\Controllers\Api\DeviceController::class, 'syncOpenPathDevices']);
        
        // Dahua devices
        Route::get('/dahua/status', [\App\Http\Controllers\Api\DeviceController::class, 'dahuaStatus']);
        Route::post('/dahua/test-connection', [\App\Http\Controllers\Api\DeviceController::class, 'testDahuaConnection']);
        Route::get('/dahua/logs', [\App\Http\Controllers\Api\DeviceController::class, 'dahuaLogs']);
        Route::post('/dahua/configure', [\App\Http\Controllers\Api\DeviceController::class, 'configureDahua']);
        Route::post('/dahua/sync-users', [\App\Http\Controllers\Api\DeviceController::class, 'syncDahuaUsers']);
        
        // Face registration
        Route::post('/faces/register', [\App\Http\Controllers\Api\DeviceController::class, 'registerFace']);
        Route::delete('/faces/{userId}', [\App\Http\Controllers\Api\DeviceController::class, 'removeFace']);
    });
    
    // Reports and Analytics
    Route::prefix('reports')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\ReportController::class, 'dashboard']);
        Route::get('/access-summary', [\App\Http\Controllers\Api\ReportController::class, 'accessSummary']);
        Route::get('/revenue', [\App\Http\Controllers\Api\ReportController::class, 'revenue']);
        Route::get('/user-activity', [\App\Http\Controllers\Api\ReportController::class, 'userActivity']);
        Route::get('/device-status', [\App\Http\Controllers\Api\ReportController::class, 'deviceStatus']);
    });
    
    // System Integration
    Route::prefix('integrations')->group(function () {
        // MindBody sync
        Route::post('/mindbody/sync-user/{userId}', [\App\Http\Controllers\Api\IntegrationController::class, 'syncMindBodyUser']);
        Route::post('/mindbody/sync-all', [\App\Http\Controllers\Api\IntegrationController::class, 'syncAllMindBodyUsers']);
        Route::get('/mindbody/status', [\App\Http\Controllers\Api\IntegrationController::class, 'mindBodyStatus']);
        
        // SkipCash integration
        Route::get('/skipcash/status', [\App\Http\Controllers\Api\IntegrationController::class, 'skipCashStatus']);
        Route::post('/skipcash/test-payment', [\App\Http\Controllers\Api\IntegrationController::class, 'testSkipCashPayment']);
    });
});

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin/v1')->group(function () {
    
    // System Configuration
    Route::get('/config', [\App\Http\Controllers\Api\AdminController::class, 'getConfig']);
    Route::put('/config', [\App\Http\Controllers\Api\AdminController::class, 'updateConfig']);
    
    // User Management (Admin only)
    Route::post('/users/{user}/activate', [\App\Http\Controllers\Api\AdminController::class, 'activateUser']);
    Route::post('/users/{user}/deactivate', [\App\Http\Controllers\Api\AdminController::class, 'deactivateUser']);
    Route::post('/users/{user}/reset-access', [\App\Http\Controllers\Api\AdminController::class, 'resetUserAccess']);
    
    // System Logs
    Route::get('/logs/system', [\App\Http\Controllers\Api\AdminController::class, 'systemLogs']);
    Route::get('/logs/access', [\App\Http\Controllers\Api\AdminController::class, 'accessLogs']);
    Route::get('/logs/payments', [\App\Http\Controllers\Api\AdminController::class, 'paymentLogs']);
    
    // Maintenance
    Route::post('/maintenance/clear-cache', [\App\Http\Controllers\Api\AdminController::class, 'clearCache']);
    Route::post('/maintenance/backup-db', [\App\Http\Controllers\Api\AdminController::class, 'backupDatabase']);
    Route::get('/maintenance/health-check', [\App\Http\Controllers\Api\AdminController::class, 'healthCheck']);
});
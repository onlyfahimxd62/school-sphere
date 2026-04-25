<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (v1)
|--------------------------------------------------------------------------
|
| Mobile clients authenticate via Sanctum personal access tokens. Tenant
| resolution always runs (the `api` middleware group registers the
| ResolveTenant middleware), so the same controllers work on subdomain or
| custom-domain deployments.
|
*/

Route::prefix('v1')->group(function () {
    // Authentication.
    Route::post('/auth/login', [\App\Http\Controllers\Api\V1\AuthController::class, 'login']);
    Route::post('/auth/logout', [\App\Http\Controllers\Api\V1\AuthController::class, 'logout'])
        ->middleware('auth:sanctum');
    Route::get('/auth/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'me'])
        ->middleware('auth:sanctum');

    Route::middleware('auth:sanctum')->group(function () {
        // Profile / device.
        Route::post('/devices/register', [\App\Http\Controllers\Api\V1\DeviceController::class, 'register']);
        Route::post('/devices/push-token', [\App\Http\Controllers\Api\V1\DeviceController::class, 'pushToken']);

        // Read-only feeds for parent / student apps.
        Route::get('/me/children', [\App\Http\Controllers\Api\V1\ParentController::class, 'children']);
        Route::get('/me/attendance', [\App\Http\Controllers\Api\V1\AttendanceApiController::class, 'mine']);
        Route::get('/me/marks', [\App\Http\Controllers\Api\V1\ResultApiController::class, 'mine']);
        Route::get('/me/fees', [\App\Http\Controllers\Api\V1\FeeApiController::class, 'mine']);
        Route::get('/me/routine', [\App\Http\Controllers\Api\V1\RoutineApiController::class, 'mine']);
        Route::get('/notices', [\App\Http\Controllers\Api\V1\NoticeApiController::class, 'index']);
        Route::get('/events', [\App\Http\Controllers\Api\V1\EventApiController::class, 'index']);

        // Mutations.
        Route::post('/fees/{bill}/pay', [\App\Http\Controllers\Api\V1\FeeApiController::class, 'pay']);
        Route::post('/leaves', [\App\Http\Controllers\Api\V1\LeaveApiController::class, 'store']);
    });

    // Public webhook endpoints (no auth, signature-verified per gateway).
    Route::post('/webhooks/payments/bkash', [\App\Domains\Payments\Webhooks\BkashWebhookController::class, '__invoke']);
    Route::post('/webhooks/payments/nagad', [\App\Domains\Payments\Webhooks\NagadWebhookController::class, '__invoke']);
    Route::post('/webhooks/payments/sslcommerz', [\App\Domains\Payments\Webhooks\SslCommerzWebhookController::class, '__invoke']);
    Route::post('/webhooks/payments/stripe', [\App\Domains\Payments\Webhooks\StripeWebhookController::class, '__invoke']);
});

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'time' => now()->toIso8601String(),
    'app' => config('app.name'),
]));

Route::middleware('auth:sanctum')->get('/user', fn (Request $request) => $request->user());

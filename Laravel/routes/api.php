<?php

declare(strict_types=1);

use App\Http\Controllers\Api\LicenseApiController;
use App\Http\Controllers\Api\McpApiController;
use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\ReleaseApiController;
use App\Http\Controllers\Api\TelemetryApiController;
use Illuminate\Support\Facades\Route;

// Stateless Streamable HTTP MCP Endpoint (AI Agents such as Antigravity IDE)
Route::middleware('throttle:mcp-api')->group(function (): void {
    Route::post('/mcp', [McpApiController::class, 'handle'])->name('api.mcp');
    Route::match(['get', 'delete'], '/mcp', [McpApiController::class, 'methodNotAllowed'])
        ->name('api.mcp.method-not-allowed');
});

Route::prefix('v1')->group(function (): void {
    Route::middleware('throttle:license-api')->group(function (): void {
        Route::post('/licenses/activate', [LicenseApiController::class, 'activate'])
            ->name('api.licenses.activate');
        Route::post('/licenses/deactivate', [LicenseApiController::class, 'deactivate'])
            ->name('api.licenses.deactivate');
        Route::post('/licenses/validate', [LicenseApiController::class, 'validateLicense'])
            ->name('api.licenses.validate');
        Route::post('/releases/check', [ReleaseApiController::class, 'check'])
            ->name('api.releases.check');
    });

    Route::middleware('throttle:telemetry-api')->group(function (): void {
        Route::post('/telemetry/ping', [TelemetryApiController::class, 'ping'])
            ->name('api.telemetry.ping');
        Route::post('/telemetry/opt-out', [TelemetryApiController::class, 'optOut'])
            ->name('api.telemetry.opt-out');
    });

    Route::get('/releases/download/{release}', [ReleaseApiController::class, 'download'])
        ->middleware(['throttle:license-api', 'signed'])
        ->name('api.releases.download');

    Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])
        ->middleware('throttle:webhook-api')
        ->name('api.webhooks.midtrans');
});

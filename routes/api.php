<?php

use App\Http\Controllers\Api\V1\MetricsApiController;
use App\Http\Controllers\Api\V1\TicketApiController;
use App\Http\Controllers\Api\V1\WebhookIngestController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public HMAC-SHA256 verified webhook ingestion endpoint
    Route::post('/webhooks/ingest', [WebhookIngestController::class, 'ingest'])->name('api.webhooks.ingest');

    // Sanctum-protected developer support endpoints
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/tickets', [TicketApiController::class, 'index'])->name('api.tickets.index');
        Route::post('/tickets', [TicketApiController::class, 'store'])->name('api.tickets.store');
        Route::get('/tickets/{ticket}', [TicketApiController::class, 'show'])->name('api.tickets.show');
        Route::patch('/tickets/{ticket}', [TicketApiController::class, 'update'])->name('api.tickets.update');
        Route::post('/tickets/{ticket}/triage', [TicketApiController::class, 'triage'])->name('api.tickets.triage');

        Route::post('/webhooks/{webhookEvent}/replay', [WebhookIngestController::class, 'replay'])->name('api.webhooks.replay');

        Route::get('/metrics', [MetricsApiController::class, 'index'])->name('api.metrics.index');
    });
});

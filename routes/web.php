<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\WebhookEventController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/messages', [TicketController::class, 'storeMessage'])->name('tickets.messages.store');
    Route::post('/tickets/{ticket}/triage', [TicketController::class, 'runTriage'])->name('tickets.triage');
    Route::post('/tickets/{ticket}/drafts/{message}/audit', [TicketController::class, 'auditDraft'])->name('tickets.drafts.audit');
    Route::patch('/tickets/{ticket}/escalate', [TicketController::class, 'escalate'])->name('tickets.escalate');
    Route::patch('/tickets/{ticket}/resolve', [TicketController::class, 'resolve'])->name('tickets.resolve');

    Route::get('/webhooks', [WebhookEventController::class, 'index'])->name('webhooks.index');
    Route::get('/webhooks/{webhookEvent}', [WebhookEventController::class, 'show'])->name('webhooks.show');
    Route::post('/webhooks/{webhookEvent}/replay', [WebhookEventController::class, 'replay'])->name('webhooks.replay');
    Route::post('/webhooks/{webhookEvent}/create-ticket', [WebhookEventController::class, 'createTicket'])->name('webhooks.create-ticket');

    Route::view('/api-docs', 'api-docs')->name('api-docs');
});

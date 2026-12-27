<?php

namespace App\Http\Controllers;

use App\Models\WebhookEvent;
use App\Services\TicketTriageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebhookEventController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $provider = $request->string('provider')->toString();

        $events = WebhookEvent::query()
            ->withCount('tickets')
            ->when($status === 'failed', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('signature_valid', false)
                        ->orWhere('http_status', '>=', 400)
                        ->orWhereNotNull('error_message');
                });
            })
            ->when($status === 'valid', function ($q): void {
                $q->where('signature_valid', true)
                    ->where('http_status', '<', 400)
                    ->whereNull('error_message');
            })
            ->when($provider !== '', fn ($q) => $q->where('provider', $provider))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $providers = WebhookEvent::query()->distinct()->pluck('provider')->sort()->values();

        return view('webhooks.index', compact('events', 'providers', 'status', 'provider'));
    }

    public function show(WebhookEvent $webhookEvent): View
    {
        $webhookEvent->load('tickets');

        return view('webhooks.show', ['event' => $webhookEvent]);
    }

    public function replay(WebhookEvent $webhookEvent): RedirectResponse
    {
        $webhookEvent->update([
            'replay_count' => $webhookEvent->replay_count + 1,
            'last_replayed_at' => now(),
        ]);

        return redirect()
            ->route('webhooks.show', $webhookEvent)
            ->with('status', "Webhook event #{$webhookEvent->id} replayed (total replays: {$webhookEvent->replay_count}).");
    }

    public function createTicket(WebhookEvent $webhookEvent, TicketTriageService $triageService): RedirectResponse
    {
        $ticket = $triageService->createTicketFromWebhook($webhookEvent);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', "Escalated webhook #{$webhookEvent->id} to ticket {$ticket->reference}.");
    }
}

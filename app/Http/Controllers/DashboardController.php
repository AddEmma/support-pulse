<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\WebhookEvent;
use App\Services\MetricsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(MetricsService $metricsService): View
    {
        $metrics = $metricsService->summary();

        $urgentTickets = Ticket::with('assignee')
            ->where('status', '!=', TicketStatus::Resolved->value)
            ->orderBy('sla_due_at')
            ->limit(6)
            ->get();

        $recentFailedWebhooks = WebhookEvent::query()
            ->where(function ($q): void {
                $q->where('signature_valid', false)
                    ->orWhere('http_status', '>=', 400)
                    ->orWhereNotNull('error_message');
            })
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', compact('metrics', 'urgentTickets', 'recentFailedWebhooks'));
    }
}

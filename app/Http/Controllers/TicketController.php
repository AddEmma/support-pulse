<?php

namespace App\Http\Controllers;

use App\Enums\AiAuditVerdict;
use App\Enums\AiFailureReason;
use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\AuditAiDraftRequest;
use App\Http\Requests\StoreTicketMessageRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\TicketTriageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'tier', 'priority', 'q']);

        $tickets = Ticket::query()
            ->with(['assignee', 'latestAiDraft'])
            ->filter($filters)
            ->orderByRaw("CASE WHEN status = 'resolved' THEN 1 ELSE 0 END")
            ->orderBy('sla_due_at')
            ->paginate(12)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'statuses' => TicketStatus::cases(),
            'tiers' => SupportTier::cases(),
            'priorities' => TicketPriority::cases(),
        ]);
    }

    public function create(): View
    {
        return view('tickets.create', [
            'tiers' => SupportTier::cases(),
            'priorities' => TicketPriority::cases(),
        ]);
    }

    public function store(StoreTicketRequest $request, TicketTriageService $triageService): RedirectResponse
    {
        $data = $request->validated();

        $ticket = Ticket::create([
            'subject' => $data['subject'],
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'channel' => $data['channel'] ?? 'email',
            'body' => $data['body'],
            'priority' => $data['priority'] ?? TicketPriority::Medium->value,
            'tier' => $data['tier'] ?? SupportTier::L1->value,
            'status' => TicketStatus::Open,
            'assigned_to' => $request->user()?->id,
        ]);

        $ticket->messages()->create([
            'author_type' => 'customer',
            'author_name' => $ticket->customer_name,
            'body' => $ticket->body,
            'is_internal' => false,
        ]);

        if ($request->boolean('run_triage', true)) {
            $triageService->triage($ticket);
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', "Ticket {$ticket->reference} created and triaged.");
    }

    public function show(Ticket $ticket): View
    {
        $ticket->load(['messages', 'assignee', 'webhookEvent']);

        return view('tickets.show', [
            'ticket' => $ticket,
            'failureReasons' => AiFailureReason::cases(),
        ]);
    }

    public function storeMessage(StoreTicketMessageRequest $request, Ticket $ticket): RedirectResponse
    {
        $isInternal = $request->boolean('is_internal');

        $ticket->messages()->create([
            'author_type' => 'agent',
            'author_name' => (string) ($request->user()?->name ?? 'Support Engineer'),
            'body' => $request->string('body')->toString(),
            'is_internal' => $isInternal,
        ]);

        if (! $isInternal) {
            $ticket->markFirstResponded();

            if ($ticket->status !== TicketStatus::Resolved) {
                $ticket->update(['status' => TicketStatus::AwaitingCustomer]);
            }
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', $isInternal ? 'Internal engineering note saved.' : 'Reply sent to customer.');
    }

    public function runTriage(Ticket $ticket, TicketTriageService $triageService): RedirectResponse
    {
        $draft = $triageService->triage($ticket);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', "AI triage draft generated ({$draft->ai_confidence}% confidence).");
    }

    public function auditDraft(
        AuditAiDraftRequest $request,
        Ticket $ticket,
        TicketMessage $message,
        TicketTriageService $triageService,
    ): RedirectResponse {
        abort_unless($message->ticket_id === $ticket->id && $message->isAiDraft(), 404);

        $verdict = AiAuditVerdict::from($request->string('verdict')->toString());
        $reason = $request->filled('failure_reason')
            ? AiFailureReason::from($request->string('failure_reason')->toString())
            : null;

        $triageService->auditDraft(
            draft: $message,
            verdict: $verdict,
            failureReason: $reason,
            auditNotes: $request->input('audit_notes'),
            finalReplyBody: $request->input('final_reply'),
            agentName: (string) ($request->user()?->name ?? 'Support Engineer'),
        );

        $msg = $verdict === AiAuditVerdict::Approved
            ? 'AI draft approved and sent to customer.'
            : 'AI draft flagged for root-cause improvement.';

        return redirect()->route('tickets.show', $ticket)->with('status', $msg);
    }

    public function escalate(Ticket $ticket): RedirectResponse
    {
        $nextTier = $ticket->tier->next();

        if ($nextTier === null) {
            return redirect()
                ->route('tickets.show', $ticket)
                ->with('status', 'Ticket is already at L3 Engineering.');
        }

        $ticket->update([
            'tier' => $nextTier,
            'status' => $nextTier === SupportTier::L3 ? TicketStatus::EscalatedL3 : $ticket->status,
        ]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', "Ticket escalated to {$nextTier->label()}.");
    }

    public function resolve(Ticket $ticket): RedirectResponse
    {
        $ticket->markFirstResponded();
        $ticket->update([
            'status' => TicketStatus::Resolved,
            'resolved_at' => now(),
        ]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', "Ticket {$ticket->reference} marked as resolved.");
    }
}

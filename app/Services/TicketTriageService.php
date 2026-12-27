<?php

namespace App\Services;

use App\Contracts\TriageProviderInterface;
use App\Enums\AiAuditVerdict;
use App\Enums\AiFailureReason;
use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;

class TicketTriageService
{
    public function __construct(
        private readonly TriageProviderInterface $triageProvider,
    ) {}

    public function triage(Ticket $ticket): TicketMessage
    {
        $ticket->loadMissing('webhookEvent');
        $result = $this->triageProvider->analyze($ticket);

        return DB::transaction(function () use ($ticket, $result): TicketMessage {
            $nextStatus = in_array($ticket->status, [TicketStatus::EscalatedL3, TicketStatus::Resolved], true)
                ? $ticket->status
                : TicketStatus::AiDrafted;

            $ticket->update([
                'category' => $result->category,
                'priority' => $result->priority,
                'tier' => $result->tier,
                'status' => $nextStatus,
            ]);

            return $ticket->messages()->create([
                'author_type' => 'ai_draft',
                'author_name' => 'SupportPulse AI',
                'body' => $result->draftReply,
                'is_internal' => false,
                'ai_confidence' => $result->confidence,
                'requires_human_handoff' => $result->requiresHumanHandoff,
                'audit_verdict' => AiAuditVerdict::Pending,
                'audit_notes' => $result->reasoning,
            ]);
        });
    }

    public function auditDraft(
        TicketMessage $draft,
        AiAuditVerdict $verdict,
        ?AiFailureReason $failureReason,
        ?string $auditNotes,
        ?string $finalReplyBody,
        string $agentName,
    ): TicketMessage {
        return DB::transaction(function () use ($draft, $verdict, $failureReason, $auditNotes, $finalReplyBody, $agentName): TicketMessage {
            $draft->update([
                'audit_verdict' => $verdict,
                'failure_reason' => $verdict === AiAuditVerdict::NeedsFix ? $failureReason : null,
                'audit_notes' => $auditNotes ?: $draft->audit_notes,
            ]);

            $ticket = $draft->ticket;
            $replyToSend = $verdict === AiAuditVerdict::Approved
                ? ($finalReplyBody ?: $draft->body)
                : $finalReplyBody;

            if (filled($replyToSend)) {
                $ticket->messages()->create([
                    'author_type' => 'agent',
                    'author_name' => $agentName,
                    'body' => (string) $replyToSend,
                    'is_internal' => false,
                ]);

                $ticket->markFirstResponded();

                if ($ticket->status !== TicketStatus::Resolved) {
                    $ticket->update(['status' => TicketStatus::AwaitingCustomer]);
                }
            }

            return $draft->fresh();
        });
    }

    public function createTicketFromWebhook(WebhookEvent $event): Ticket
    {
        return DB::transaction(function () use ($event): Ticket {
            $payloadSnippet = json_encode($event->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
            $errorLine = $event->error_message ? "Error: {$event->error_message}\n" : '';
            $sigLine = $event->signature_valid ? 'Valid HMAC-SHA256' : 'INVALID HMAC-SHA256 signature';

            $ticket = Ticket::create([
                'subject' => "[Webhook {$event->http_status}] {$event->provider}: {$event->event_type}",
                'customer_name' => ucfirst($event->provider).' Integration',
                'customer_email' => data_get($event->payload, 'customer_email', "alerts@{$event->provider}.example"),
                'channel' => 'webhook',
                'body' => "Auto-escalated from webhook event #{$event->id} ({$event->external_id}).\nSignature: {$sigLine}\n{$errorLine}\nPayload:\n{$payloadSnippet}",
                'status' => TicketStatus::Open,
                'priority' => $event->http_status >= 500 ? TicketPriority::Urgent : TicketPriority::High,
                'tier' => $event->signature_valid ? SupportTier::L2 : SupportTier::L2,
                'category' => 'webhook',
                'webhook_event_id' => $event->id,
            ]);

            $ticket->messages()->create([
                'author_type' => 'customer',
                'author_name' => $ticket->customer_name,
                'body' => $ticket->body,
                'is_internal' => false,
            ]);

            $this->triage($ticket);

            return $ticket->fresh(['messages', 'webhookEvent']);
        });
    }
}

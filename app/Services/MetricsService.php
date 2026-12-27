<?php

namespace App\Services;

use App\Enums\AiAuditVerdict;
use App\Enums\AiFailureReason;
use App\Enums\SupportTier;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\WebhookEvent;

class MetricsService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $totalTickets = Ticket::count();
        $openTickets = Ticket::open()->count();
        $slaBreachedCount = Ticket::slaBreached()->count();
        $slaComplianceRate = $totalTickets > 0
            ? round((($totalTickets - $slaBreachedCount) / $totalTickets) * 100, 1)
            : 100.0;

        $ticketsByTier = [
            SupportTier::L1->value => Ticket::open()->where('tier', SupportTier::L1->value)->count(),
            SupportTier::L2->value => Ticket::open()->where('tier', SupportTier::L2->value)->count(),
            SupportTier::L3->value => Ticket::open()->where('tier', SupportTier::L3->value)->count(),
        ];

        $aiDrafts = TicketMessage::where('author_type', 'ai_draft')->get();
        $aiTotalDrafts = $aiDrafts->count();
        $aiAudited = $aiDrafts->filter(
            fn (TicketMessage $m): bool => in_array($m->audit_verdict, [AiAuditVerdict::Approved, AiAuditVerdict::NeedsFix], true)
        );
        $aiAuditedCount = $aiAudited->count();
        $aiApprovedCount = $aiAudited->where('audit_verdict', AiAuditVerdict::Approved)->count();
        $aiHandoffCount = $aiDrafts->where('requires_human_handoff', true)->count();

        $aiApprovalRate = $aiAuditedCount > 0
            ? round(($aiApprovedCount / $aiAuditedCount) * 100, 1)
            : 0.0;
        $aiHandoffRate = $aiTotalDrafts > 0
            ? round(($aiHandoffCount / $aiTotalDrafts) * 100, 1)
            : 0.0;

        $failureBreakdown = [];
        foreach (AiFailureReason::cases() as $reason) {
            $count = $aiDrafts->where('failure_reason', $reason)->count();
            if ($count > 0) {
                $failureBreakdown[$reason->label()] = $count;
            }
        }
        arsort($failureBreakdown);

        $webhooksTotal = WebhookEvent::count();
        $webhooksFailed = WebhookEvent::where(function ($query): void {
            $query->where('signature_valid', false)
                ->orWhere('http_status', '>=', 400)
                ->orWhereNotNull('error_message');
        })->count();
        $webhookSuccessRate = $webhooksTotal > 0
            ? round((($webhooksTotal - $webhooksFailed) / $webhooksTotal) * 100, 1)
            : 100.0;

        return [
            'total_tickets' => $totalTickets,
            'open_tickets' => $openTickets,
            'tickets_by_tier' => $ticketsByTier,
            'sla_breached_count' => $slaBreachedCount,
            'sla_compliance_rate' => $slaComplianceRate,
            'ai_total_drafts' => $aiTotalDrafts,
            'ai_audited_drafts' => $aiAuditedCount,
            'ai_approved_drafts' => $aiApprovedCount,
            'ai_approval_rate' => $aiApprovalRate,
            'ai_handoff_rate' => $aiHandoffRate,
            'ai_failure_breakdown' => $failureBreakdown,
            'webhooks_total' => $webhooksTotal,
            'webhooks_failed' => $webhooksFailed,
            'webhook_success_rate' => $webhookSuccessRate,
        ];
    }
}

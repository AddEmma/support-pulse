<?php

namespace Tests\Feature;

use App\Enums\AiAuditVerdict;
use App\Enums\AiFailureReason;
use App\Models\Ticket;
use App\Models\User;
use App\Services\MetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiTriageAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_approving_ai_draft_sends_reply_and_updates_metrics(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create([
            'subject' => 'HTTP 429 rate limit question',
            'body' => 'Hitting too many requests during sync.',
        ]);

        $this->actingAs($user)->post(route('tickets.triage', $ticket))->assertRedirect();
        $draft = $ticket->messages()->where('author_type', 'ai_draft')->firstOrFail();

        $this->actingAs($user)
            ->post(route('tickets.drafts.audit', [$ticket, $draft]), [
                'verdict' => AiAuditVerdict::Approved->value,
            ])
            ->assertRedirect();

        $this->assertSame(AiAuditVerdict::Approved, $draft->fresh()->audit_verdict);
        $this->assertNotNull($ticket->fresh()->first_responded_at);
        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => $ticket->id,
            'author_type' => 'agent',
        ]);

        $metrics = app(MetricsService::class)->summary();
        $this->assertSame(100.0, $metrics['ai_approval_rate']);
    }

    public function test_flagging_ai_draft_records_failure_reason_for_root_cause_metrics(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create([
            'subject' => '504 timeout bug',
            'body' => 'Server keeps returning 504 timeout.',
        ]);

        $this->actingAs($user)->post(route('tickets.triage', $ticket))->assertRedirect();
        $draft = $ticket->messages()->where('author_type', 'ai_draft')->firstOrFail();
        $this->assertTrue($draft->requires_human_handoff);

        $this->actingAs($user)
            ->post(route('tickets.drafts.audit', [$ticket, $draft]), [
                'verdict' => AiAuditVerdict::NeedsFix->value,
                'failure_reason' => AiFailureReason::Hallucination->value,
                'audit_notes' => 'Suggested a query param that does not exist.',
            ])
            ->assertRedirect();

        $metrics = app(MetricsService::class)->summary();
        $this->assertSame(0.0, $metrics['ai_approval_rate']);
        $this->assertSame(100.0, $metrics['ai_handoff_rate']);
        $this->assertSame(1, $metrics['ai_failure_breakdown'][AiFailureReason::Hallucination->label()]);
    }
}

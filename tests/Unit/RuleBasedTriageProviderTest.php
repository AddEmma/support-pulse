<?php

namespace Tests\Unit;

use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Services\Triage\RuleBasedTriageProvider;
use Tests\TestCase;

class RuleBasedTriageProviderTest extends TestCase
{
    public function test_classifies_hmac_signature_issue_as_l2_webhook_without_handoff(): void
    {
        $provider = new RuleBasedTriageProvider;
        $ticket = new Ticket([
            'subject' => 'Invalid X-Webhook-Signature error',
            'customer_name' => 'Maya',
            'body' => 'HMAC validation fails after secret rotation.',
        ]);

        $result = $provider->analyze($ticket);

        $this->assertSame('webhook', $result->category);
        $this->assertSame(SupportTier::L2, $result->tier);
        $this->assertSame(TicketPriority::High, $result->priority);
        $this->assertFalse($result->requiresHumanHandoff);
        $this->assertGreaterThanOrEqual(75, $result->confidence);
    }

    public function test_classifies_rate_limit_429_as_l1(): void
    {
        $provider = new RuleBasedTriageProvider;
        $ticket = new Ticket([
            'subject' => 'Seeing HTTP 429 too many requests',
            'customer_name' => 'Priya',
            'body' => 'Sync job hits rate limit at 120 req/min.',
        ]);

        $result = $provider->analyze($ticket);

        $this->assertSame('rate_limit', $result->category);
        $this->assertSame(SupportTier::L1, $result->tier);
        $this->assertFalse($result->requiresHumanHandoff);
    }

    public function test_classifies_504_timeout_as_urgent_l3_requiring_handoff(): void
    {
        $provider = new RuleBasedTriageProvider;
        $ticket = new Ticket([
            'subject' => '504 timeout on webhook delivery',
            'customer_name' => 'Jonas',
            'body' => 'Upstream endpoint keeps returning 504 timeout.',
        ]);

        $result = $provider->analyze($ticket);

        $this->assertSame('bug', $result->category);
        $this->assertSame(SupportTier::L3, $result->tier);
        $this->assertSame(TicketPriority::Urgent, $result->priority);
        $this->assertTrue($result->requiresHumanHandoff);
    }

    public function test_flags_ambiguous_request_for_human_handoff(): void
    {
        $provider = new RuleBasedTriageProvider;
        $ticket = new Ticket([
            'subject' => 'Custom onboarding workflow question',
            'customer_name' => 'Tom',
            'body' => 'Can we map custom CRM labels across two teams?',
        ]);

        $result = $provider->analyze($ticket);

        $this->assertSame('general', $result->category);
        $this->assertTrue($result->requiresHumanHandoff);
    }
}

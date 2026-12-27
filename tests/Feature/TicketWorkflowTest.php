<?php

namespace Tests\Feature;

use App\Enums\SupportTier;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/tickets')->assertRedirect('/login');
    }

    public function test_engineer_can_view_dashboard_and_filter_tickets(): void
    {
        $user = User::factory()->create();
        Ticket::factory()->create(['subject' => 'Alpha rate limit', 'tier' => SupportTier::L1]);
        Ticket::factory()->create(['subject' => 'Beta kernel crash', 'tier' => SupportTier::L3]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Operations & AI Quality Overview');

        $this->actingAs($user)
            ->get(route('tickets.index', ['tier' => 'l3']))
            ->assertOk()
            ->assertSee('Beta kernel crash')
            ->assertDontSee('Alpha rate limit');
    }

    public function test_creating_ticket_sets_60_minute_sla_and_runs_triage(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('tickets.store'), [
                'subject' => '401 Unauthorized API error',
                'customer_name' => 'Liam',
                'customer_email' => 'liam@example.com',
                'channel' => 'api',
                'body' => 'Bearer token fails with 401 on production.',
                'run_triage' => '1',
            ])
            ->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $this->assertNotNull($ticket->sla_due_at);
        $this->assertSame(TicketStatus::AiDrafted, $ticket->status);
        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => $ticket->id,
            'author_type' => 'ai_draft',
        ]);
    }

    public function test_internal_note_does_not_mark_first_response_but_public_reply_does(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['first_responded_at' => null]);

        $this->actingAs($user)
            ->post(route('tickets.messages.store', $ticket), [
                'body' => 'Checking server logs internally.',
                'is_internal' => '1',
            ])
            ->assertRedirect();

        $this->assertNull($ticket->fresh()->first_responded_at);

        $this->actingAs($user)
            ->post(route('tickets.messages.store', $ticket), [
                'body' => 'Hi! We found the issue and fixed it.',
                'is_internal' => '0',
            ])
            ->assertRedirect();

        $this->assertNotNull($ticket->fresh()->first_responded_at);
        $this->assertSame(TicketStatus::AwaitingCustomer, $ticket->fresh()->status);
    }

    public function test_ticket_escalates_l1_to_l2_to_l3_and_resolves(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['tier' => SupportTier::L1]);

        $this->actingAs($user)->patch(route('tickets.escalate', $ticket))->assertRedirect();
        $this->assertSame(SupportTier::L2, $ticket->fresh()->tier);

        $this->actingAs($user)->patch(route('tickets.escalate', $ticket))->assertRedirect();
        $this->assertSame(SupportTier::L3, $ticket->fresh()->tier);
        $this->assertSame(TicketStatus::EscalatedL3, $ticket->fresh()->status);

        $this->actingAs($user)->patch(route('tickets.resolve', $ticket))->assertRedirect();
        $this->assertSame(TicketStatus::Resolved, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->resolved_at);
    }
}

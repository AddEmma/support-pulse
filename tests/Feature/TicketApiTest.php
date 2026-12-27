<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_endpoints_require_sanctum_token(): void
    {
        $this->getJson('/api/v1/tickets')->assertUnauthorized();
        $this->getJson('/api/v1/metrics')->assertUnauthorized();
    }

    public function test_validates_ticket_creation_payload(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tickets', [
            'subject' => '',
            'customer_email' => 'not-an-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subject', 'customer_name', 'customer_email', 'body']);
    }

    public function test_full_api_ticket_lifecycle_and_metrics_contract(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $createRes = $this->postJson('/api/v1/tickets', [
            'subject' => 'Stripe invoice payment_failed webhook delay',
            'customer_name' => 'David',
            'customer_email' => 'david@example.com',
            'body' => 'Renewal payment failed on Stripe invoice.',
            'run_triage' => true,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.category', 'billing')
            ->assertJsonPath('data.status', 'ai_drafted');

        $ticketId = $createRes->json('data.id');

        $this->getJson('/api/v1/tickets?category=billing')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson("/api/v1/tickets/{$ticketId}", [
            'tier' => 'l2',
            'status' => 'resolved',
        ])
            ->assertOk()
            ->assertJsonPath('data.tier', 'l2')
            ->assertJsonPath('data.status', 'resolved');

        $this->postJson("/api/v1/tickets/{$ticketId}/triage")
            ->assertCreated()
            ->assertJsonPath('draft.author_type', 'ai_draft');

        $this->getJson('/api/v1/metrics')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_tickets',
                    'open_tickets',
                    'tickets_by_tier' => ['l1', 'l2', 'l3'],
                    'sla_compliance_rate',
                    'ai_approval_rate',
                    'ai_handoff_rate',
                    'webhook_success_rate',
                ],
            ]);

        $this->assertNotNull(Ticket::findOrFail($ticketId)->resolved_at);
    }
}

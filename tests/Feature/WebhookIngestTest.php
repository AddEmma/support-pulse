<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\WebhookSignatureVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookIngestTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingests_valid_signed_webhook_event(): void
    {
        $payload = json_encode([
            'provider' => 'fansapi',
            'event_type' => 'creator.media_synced',
            'id' => 'evt_ok_123',
            'status' => 'ok',
        ]);
        $signature = app(WebhookSignatureVerifier::class)->sign($payload);

        $response = $this->call(
            'POST',
            '/api/v1/webhooks/ingest',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
            ],
            $payload,
        );

        $response->assertCreated()
            ->assertJsonPath('event.signature_valid', true)
            ->assertJsonPath('event.event_type', 'creator.media_synced');

        $this->assertDatabaseHas('webhook_events', [
            'external_id' => 'evt_ok_123',
            'signature_valid' => true,
            'http_status' => 201,
        ]);
    }

    public function test_rejects_invalid_signature_but_persists_forensic_log(): void
    {
        $payload = json_encode([
            'provider' => 'fansapi',
            'event_type' => 'webhook.attack_probe',
            'id' => 'evt_bad_1',
        ]);

        $response = $this->call(
            'POST',
            '/api/v1/webhooks/ingest',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_WEBHOOK_SIGNATURE' => 'forged-signature',
            ],
            $payload,
        );

        $response->assertUnauthorized()
            ->assertJsonPath('event.signature_valid', false);

        $this->assertDatabaseHas('webhook_events', [
            'external_id' => 'evt_bad_1',
            'signature_valid' => false,
            'http_status' => 401,
        ]);
    }

    public function test_auto_creates_ticket_for_failed_signed_webhook_when_requested(): void
    {
        $payload = json_encode([
            'provider' => 'fansapi',
            'event_type' => 'webhook.delivery_timeout',
            'id' => 'evt_fail_9',
            'status' => 'failed',
            'error' => '504 Gateway Timeout',
            'auto_ticket' => true,
        ]);
        $signature = app(WebhookSignatureVerifier::class)->sign($payload);

        $response = $this->call(
            'POST',
            '/api/v1/webhooks/ingest',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
            ],
            $payload,
        );

        $response->assertCreated();
        $this->assertNotNull($response->json('ticket_reference'));
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas('ticket_messages', ['author_type' => 'ai_draft']);
    }

    public function test_engineer_can_replay_webhook_and_convert_to_ticket(): void
    {
        $user = User::factory()->create();
        $event = WebhookEvent::factory()->failed()->create();

        $this->actingAs($user)
            ->post(route('webhooks.replay', $event))
            ->assertRedirect(route('webhooks.show', $event));

        $this->assertSame(1, $event->fresh()->replay_count);
        $this->assertNotNull($event->fresh()->last_replayed_at);

        $this->actingAs($user)
            ->post(route('webhooks.create-ticket', $event))
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', ['webhook_event_id' => $event->id]);
    }
}

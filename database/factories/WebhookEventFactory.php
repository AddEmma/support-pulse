<?php

namespace Database\Factories;

use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookEvent>
 */
class WebhookEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => fake()->randomElement(['fansapi', 'stripe']),
            'event_type' => fake()->randomElement([
                'webhook.delivery_succeeded',
                'invoice.payment_succeeded',
                'api.token_rotated',
            ]),
            'external_id' => 'evt_'.fake()->unique()->bothify('??########'),
            'signature_header' => hash('sha256', fake()->uuid()),
            'signature_valid' => true,
            'headers' => ['content-type' => 'application/json', 'user-agent' => 'SupportPulse-Webhook/1.0'],
            'payload' => ['status' => 'ok', 'attempt' => 1],
            'http_status' => 200,
            'processing_ms' => fake()->numberBetween(18, 190),
            'replay_count' => 0,
            'error_message' => null,
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'event_type' => 'webhook.delivery_timeout',
            'http_status' => 504,
            'payload' => ['status' => 'failed', 'error' => 'Upstream endpoint timed out after 5000ms'],
            'error_message' => 'Upstream endpoint timed out after 5000ms',
        ]);
    }

    public function invalidSignature(): static
    {
        return $this->state(fn (): array => [
            'signature_valid' => false,
            'http_status' => 401,
            'error_message' => 'Invalid HMAC-SHA256 webhook signature.',
        ]);
    }
}

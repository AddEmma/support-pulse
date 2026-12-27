<?php

namespace Database\Factories;

use App\Enums\AiAuditVerdict;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketMessage>
 */
class TicketMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'author_type' => 'customer',
            'author_name' => fake()->name(),
            'body' => fake()->paragraph(),
            'is_internal' => false,
        ];
    }

    public function aiDraft(int $confidence = 85, AiAuditVerdict $verdict = AiAuditVerdict::Pending): static
    {
        return $this->state(fn (): array => [
            'author_type' => 'ai_draft',
            'author_name' => 'SupportPulse AI',
            'ai_confidence' => $confidence,
            'requires_human_handoff' => $confidence < (int) config('supportpulse.ai_handoff_threshold', 75),
            'audit_verdict' => $verdict,
        ]);
    }
}

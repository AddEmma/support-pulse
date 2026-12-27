<?php

namespace Database\Factories;

use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(5),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'channel' => fake()->randomElement(['email', 'telegram', 'api', 'webhook']),
            'body' => fake()->paragraph(),
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Medium,
            'tier' => SupportTier::L1,
            'category' => 'general',
            'sla_due_at' => now()->addMinutes(60),
        ];
    }

    public function resolvedWithinSla(): static
    {
        return $this->state(fn (): array => [
            'status' => TicketStatus::Resolved,
            'first_responded_at' => now()->subMinutes(40),
            'sla_due_at' => now()->subMinutes(15),
            'resolved_at' => now()->subMinutes(10),
        ]);
    }

    public function slaBreached(): static
    {
        return $this->state(fn (): array => [
            'status' => TicketStatus::Open,
            'created_at' => now()->subMinutes(95),
            'sla_due_at' => now()->subMinutes(35),
            'first_responded_at' => null,
        ]);
    }
}

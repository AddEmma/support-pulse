<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'subject' => $this->subject,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'channel' => $this->channel,
            'body' => $this->body,
            'status' => $this->status?->value,
            'priority' => $this->priority?->value,
            'tier' => $this->tier?->value,
            'category' => $this->category,
            'webhook_event_id' => $this->webhook_event_id,
            'sla_due_at' => $this->sla_due_at?->toIso8601String(),
            'sla_breached' => $this->isSlaBreached(),
            'sla_status' => $this->slaStatusLabel(),
            'first_responded_at' => $this->first_responded_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'messages' => TicketMessageResource::collection($this->whenLoaded('messages')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

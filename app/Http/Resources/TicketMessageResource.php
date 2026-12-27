<?php

namespace App\Http\Resources;

use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TicketMessage
 */
class TicketMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'author_type' => $this->author_type,
            'author_name' => $this->author_name,
            'body' => $this->body,
            'is_internal' => $this->is_internal,
            'ai_confidence' => $this->ai_confidence,
            'requires_human_handoff' => $this->requires_human_handoff,
            'audit_verdict' => $this->audit_verdict?->value,
            'failure_reason' => $this->failure_reason?->value,
            'audit_notes' => $this->audit_notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

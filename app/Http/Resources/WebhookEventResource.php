<?php

namespace App\Http\Resources;

use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WebhookEvent
 */
class WebhookEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'event_type' => $this->event_type,
            'external_id' => $this->external_id,
            'signature_valid' => $this->signature_valid,
            'http_status' => $this->http_status,
            'status_label' => $this->statusLabel(),
            'processing_ms' => $this->processing_ms,
            'replay_count' => $this->replay_count,
            'last_replayed_at' => $this->last_replayed_at?->toIso8601String(),
            'error_message' => $this->error_message,
            'payload' => $this->payload,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

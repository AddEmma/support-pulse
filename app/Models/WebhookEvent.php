<?php

namespace App\Models;

use Database\Factories\WebhookEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebhookEvent extends Model
{
    /** @use HasFactory<WebhookEventFactory> */
    use HasFactory;

    protected $fillable = [
        'provider',
        'event_type',
        'external_id',
        'signature_header',
        'signature_valid',
        'headers',
        'payload',
        'http_status',
        'processing_ms',
        'replay_count',
        'last_replayed_at',
        'error_message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'headers' => 'array',
            'payload' => 'array',
            'http_status' => 'integer',
            'processing_ms' => 'integer',
            'replay_count' => 'integer',
            'last_replayed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function isFailed(): bool
    {
        return ! $this->signature_valid
            || $this->http_status >= 400
            || filled($this->error_message);
    }

    public function statusLabel(): string
    {
        if (! $this->signature_valid) {
            return 'Invalid Signature';
        }

        if ($this->http_status >= 400 || filled($this->error_message)) {
            return 'Failed';
        }

        return 'Verified';
    }
}

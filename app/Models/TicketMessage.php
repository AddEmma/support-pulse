<?php

namespace App\Models;

use App\Enums\AiAuditVerdict;
use App\Enums\AiFailureReason;
use Database\Factories\TicketMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketMessage extends Model
{
    /** @use HasFactory<TicketMessageFactory> */
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'author_type',
        'author_name',
        'body',
        'is_internal',
        'ai_confidence',
        'requires_human_handoff',
        'audit_verdict',
        'failure_reason',
        'audit_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'ai_confidence' => 'integer',
            'requires_human_handoff' => 'boolean',
            'audit_verdict' => AiAuditVerdict::class,
            'failure_reason' => AiFailureReason::class,
        ];
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function isAiDraft(): bool
    {
        return $this->author_type === 'ai_draft';
    }
}

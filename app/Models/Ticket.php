<?php

namespace App\Models;

use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'subject',
        'customer_name',
        'customer_email',
        'channel',
        'body',
        'status',
        'priority',
        'tier',
        'category',
        'assigned_to',
        'webhook_event_id',
        'first_responded_at',
        'sla_due_at',
        'resolved_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            if (blank($ticket->reference)) {
                $nextNumber = ((int) static::max('id')) + 1001;
                $candidate = 'SUP-'.$nextNumber;

                while (static::where('reference', $candidate)->exists()) {
                    $nextNumber++;
                    $candidate = 'SUP-'.$nextNumber;
                }

                $ticket->reference = $candidate;
            }

            if ($ticket->sla_due_at === null) {
                $ticket->sla_due_at = now()->addMinutes((int) config('supportpulse.sla_minutes', 60));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'tier' => SupportTier::class,
            'first_responded_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<TicketMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasOne<TicketMessage, $this>
     */
    public function latestAiDraft(): HasOne
    {
        return $this->hasOne(TicketMessage::class)
            ->where('author_type', 'ai_draft')
            ->latestOfMany();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<WebhookEvent, $this>
     */
    public function webhookEvent(): BelongsTo
    {
        return $this->belongsTo(WebhookEvent::class);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', '!=', TicketStatus::Resolved->value);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeSlaBreached(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where(function (Builder $unresponded): void {
                $unresponded->whereNull('first_responded_at')
                    ->where('status', '!=', TicketStatus::Resolved->value)
                    ->where('sla_due_at', '<', now());
            })->orWhere(function (Builder $late): void {
                $late->whereNotNull('first_responded_at')
                    ->whereColumn('first_responded_at', '>', 'sla_due_at');
            });
        });
    }

    /**
     * @param  Builder<Ticket>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Ticket>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['tier'] ?? null, fn (Builder $q, string $tier) => $q->where('tier', $tier))
            ->when($filters['priority'] ?? null, fn (Builder $q, string $priority) => $q->where('priority', $priority))
            ->when($filters['q'] ?? null, function (Builder $q, string $search): void {
                $term = '%'.$search.'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('reference', 'like', $term)
                        ->orWhere('subject', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('customer_email', 'like', $term)
                        ->orWhere('body', 'like', $term);
                });
            });
    }

    public function isSlaBreached(): bool
    {
        if ($this->first_responded_at !== null) {
            return $this->first_responded_at->greaterThan($this->sla_due_at);
        }

        if ($this->status === TicketStatus::Resolved) {
            return false;
        }

        return now()->greaterThan($this->sla_due_at);
    }

    public function slaStatusLabel(): string
    {
        if ($this->first_responded_at !== null) {
            return $this->isSlaBreached() ? 'Responded Late' : 'SLA Met';
        }

        if ($this->status === TicketStatus::Resolved) {
            return 'Resolved';
        }

        if ($this->isSlaBreached()) {
            return 'SLA Breached';
        }

        $minutes = (int) max(0, now()->diffInMinutes($this->sla_due_at, false));

        return "Due in {$minutes}m";
    }

    public function markFirstResponded(): void
    {
        if ($this->first_responded_at === null) {
            $this->forceFill(['first_responded_at' => now()])->save();
        }
    }
}

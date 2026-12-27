<?php

namespace App\Data;

use App\Enums\SupportTier;
use App\Enums\TicketPriority;

readonly class TriageResult
{
    public function __construct(
        public string $category,
        public TicketPriority $priority,
        public SupportTier $tier,
        public int $confidence,
        public bool $requiresHumanHandoff,
        public string $draftReply,
        public string $reasoning,
    ) {}
}

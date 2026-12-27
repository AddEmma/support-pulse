<?php

namespace App\Contracts;

use App\Data\TriageResult;
use App\Models\Ticket;

interface TriageProviderInterface
{
    public function analyze(Ticket $ticket): TriageResult;
}

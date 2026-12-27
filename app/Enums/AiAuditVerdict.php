<?php

namespace App\Enums;

enum AiAuditVerdict: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case NeedsFix = 'needs_fix';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Review',
            self::Approved => 'Approved',
            self::NeedsFix => 'Needs Fix',
        };
    }
}

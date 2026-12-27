<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case AiDrafted = 'ai_drafted';
    case AwaitingCustomer = 'awaiting_customer';
    case EscalatedL3 = 'escalated_l3';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::AiDrafted => 'AI Drafted',
            self::AwaitingCustomer => 'Awaiting Customer',
            self::EscalatedL3 => 'Escalated (L3)',
            self::Resolved => 'Resolved',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::AiDrafted => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::AwaitingCustomer => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::EscalatedL3 => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::Resolved => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        };
    }
}

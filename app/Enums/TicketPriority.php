<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
            self::Urgent => 'Urgent',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'bg-slate-100 text-slate-600 ring-slate-500/20',
            self::Medium => 'bg-blue-50 text-blue-700 ring-blue-600/20',
            self::High => 'bg-orange-50 text-orange-700 ring-orange-600/20',
            self::Urgent => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}

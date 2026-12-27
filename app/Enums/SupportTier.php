<?php

namespace App\Enums;

enum SupportTier: string
{
    case L1 = 'l1';
    case L2 = 'l2';
    case L3 = 'l3';

    public function label(): string
    {
        return match ($this) {
            self::L1 => 'L1 Support',
            self::L2 => 'L2 API / Debug',
            self::L3 => 'L3 Engineering',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::L1 => self::L2,
            self::L2 => self::L3,
            self::L3 => null,
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::L1 => 'bg-slate-100 text-slate-700 ring-slate-500/20',
            self::L2 => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::L3 => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}

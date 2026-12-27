<?php

namespace App\Enums;

enum AiFailureReason: string
{
    case MissingKb = 'missing_kb';
    case WrongEscalation = 'wrong_escalation';
    case UnclearSteps = 'unclear_steps';
    case Hallucination = 'hallucination';
    case ToneIssue = 'tone_issue';

    public function label(): string
    {
        return match ($this) {
            self::MissingKb => 'Missing KB Article',
            self::WrongEscalation => 'Wrong Escalation Tier',
            self::UnclearSteps => 'Unclear Debug Steps',
            self::Hallucination => 'Inaccurate / Hallucination',
            self::ToneIssue => 'Tone / Clarity Issue',
        };
    }
}

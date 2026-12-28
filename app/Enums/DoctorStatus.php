<?php

namespace App\Enums;

enum DoctorStatus: string
{
    case Active = 'active';
    case Interested = 'interested';
    case Former = 'former';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Me atiendo',
            self::Interested => 'Me interesa',
            self::Former => 'Ya no voy',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'text-accent-secondary bg-accent-secondary/10 border-accent-secondary/30',
            self::Interested => 'text-blue-400 bg-blue-400/10 border-blue-400/30',
            self::Former => 'text-text-muted bg-white/5 border-white/10',
        };
    }
}

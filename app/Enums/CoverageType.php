<?php

namespace App\Enums;

enum CoverageType: string
{
    case Covers = 'covers';
    case Reimbursement = 'reimbursement';
    case Private = 'private';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Covers => 'Me cubre',
            self::Reimbursement => 'Por reintegro',
            self::Private => 'Solo particular',
            self::Unknown => 'Cobertura sin verificar',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Covers => 'text-accent-secondary bg-accent-secondary/10 border-accent-secondary/30',
            self::Reimbursement => 'text-blue-400 bg-blue-400/10 border-blue-400/30',
            self::Private => 'text-amber-400 bg-amber-400/10 border-amber-400/30',
            self::Unknown => 'text-text-muted bg-white/5 border-white/10',
        };
    }
}

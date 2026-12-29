<?php

namespace App\Enums;

enum Discipline: string
{
    case Running = 'running';
    case Functional = 'functional';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'Running',
            self::Functional => 'Funcional',
        };
    }

    public static function fromType(?string $type): self
    {
        return $type === self::Functional->value ? self::Functional : self::Running;
    }
}

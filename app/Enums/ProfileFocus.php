<?php

namespace App\Enums;

enum ProfileFocus: string
{
    case Training = 'training';
    case Health = 'health';

    public function label(): string
    {
        return match ($this) {
            self::Training => 'Quiero entrenar',
            self::Health => 'Quiero ordenar mi salud',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Training => 'Entrenamientos, carreras y objetivos a mano.',
            self::Health => 'Estudios, órdenes y médicos en primer plano.',
        };
    }
}

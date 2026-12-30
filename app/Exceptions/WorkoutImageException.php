<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * El mensaje está pensado para mostrarse tal cual a la persona.
 */
class WorkoutImageException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('La lectura de capturas no está configurada.');
    }

    public static function quotaExceeded(): self
    {
        return new self('El servicio de lectura llegó a su límite. Probá más tarde o cargalo a mano.');
    }

    public static function unavailable(?Throwable $previous = null): self
    {
        return new self('No pudimos leer la captura en este momento. Probá de nuevo o cargalo a mano.', previous: $previous);
    }

    public static function unreadable(): self
    {
        return new self('No encontramos datos legibles en la imagen. Probá con la pantalla de detalles.');
    }

    public static function notAWorkout(): self
    {
        return new self('La imagen no parece ser de un entrenamiento.');
    }

    public static function unsupportedSport(): self
    {
        return new self('Por ahora solo cargamos running y funcional.');
    }
}

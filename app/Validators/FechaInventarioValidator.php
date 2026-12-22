<?php

class FechaInventarioValidator
{
    // Recibe fechas de calendario ya normalizadas como AAAA-MM-DD.
    public static function exigirNoFutura(string $fecha, ?DateTimeImmutable $ahora = null): void
    {
        $zona = new DateTimeZone('America/Bogota');
        $hoy = ($ahora ?? new DateTimeImmutable('now', $zona))->setTimezone($zona)->format('Y-m-d');

        if ($fecha > $hoy) {
            throw new InvalidArgumentException("La fecha efectiva de inventario no puede ser futura (hora de Colombia)");
        }
    }
}

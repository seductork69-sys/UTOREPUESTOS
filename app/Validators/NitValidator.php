<?php

class NitValidator
{
    public static function validar(mixed $valor, ?string $nitActual = null): string
    {
        if (!is_string($valor) || !preg_match(
            '/\A([0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+|[0-9]{1,3}(?: [0-9]{3})+) ?- ?([0-9])\z/',
            trim($valor, ' '),
            $partes
        )) {
            throw new InvalidArgumentException("Ingrese el NIT colombiano y su dígito de verificación, separados por un guion");
        }

        $base = str_replace(['.', ' '], '', $partes[1]);
        if (strlen($base) > 18 || trim($base, '0') === '') {
            throw new InvalidArgumentException("La base del NIT debe ser distinta de cero y ajustarse al tamaño disponible");
        }

        if (strlen($base) !== 9) {
            if ($valor === $nitActual) {
                return $nitActual;
            }

            throw new InvalidArgumentException(
                "Esta longitud de NIT requiere verificación documental. El alta o cambio aún no está habilitado"
            );
        }

        $suma = 0;
        foreach ([3, 7, 13, 17, 19, 23, 29, 37, 41] as $posicion => $peso) {
            $suma += (int) $base[8 - $posicion] * $peso;
        }

        $residuo = $suma % 11;
        $dv = $residuo < 2 ? $residuo : 11 - $residuo;
        if ((string) $dv !== $partes[2]) {
            throw new InvalidArgumentException("El dígito de verificación no coincide con el NIT informado");
        }

        // Conservar el dato histórico si el operador solo editó otros campos.
        return $valor === $nitActual ? $nitActual : $base . '-' . $partes[2];
    }
}

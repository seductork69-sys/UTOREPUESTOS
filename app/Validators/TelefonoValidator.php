<?php

class TelefonoValidator
{
    public static function validarColombiano(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_string($valor)) {
            $telefono = trim($valor, ' ');
            if ($telefono === '') {
                return null;
            }

            if (preg_match('/\A(?:\+57 ?)?(3[0-9]{9}|60[1245678][0-9]{7})\z/', $telefono, $partes)) {
                return $partes[1];
            }
        }

        throw new InvalidArgumentException(
            "Ingrese un celular o fijo colombiano de 10 dígitos, con +57 opcional y sin extensión"
        );
    }
}

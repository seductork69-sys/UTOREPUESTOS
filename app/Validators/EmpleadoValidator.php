<?php

require_once __DIR__ . "/TelefonoValidator.php";

class EmpleadoValidator
{
    public static function validarNombre(mixed $valor): string
    {
        if (!is_string($valor) || !preg_match('/\p{L}/u', $valor)) {
            throw new InvalidArgumentException("El nombre debe contener al menos una letra");
        }

        // Algunas escrituras usan uniones invisibles entre letras o marcas.
        $sinUnionesValidas = preg_replace(
            '/(?<=[\p{L}\p{M}])[\x{200C}\x{200D}](?=[\p{L}\p{M}])/u',
            '',
            $valor
        );

        if (preg_match('/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}\x{034F}\x{115F}\x{1160}\x{3164}\x{FFA0}]/u', $sinUnionesValidas)) {
            throw new InvalidArgumentException("El nombre contiene caracteres de control o invisibles no permitidos");
        }

        $nombre = trim($valor, ' ');

        if (mb_strlen($nombre, 'UTF-8') > 100) {
            throw new InvalidArgumentException("El nombre debe tener como máximo 100 caracteres");
        }

        return $nombre;
    }

    public static function validarDocumento(mixed $valor): string
    {
        $documento = is_string($valor) ? trim($valor, ' ') : '';

        if (!preg_match('/\A(?!0+\z)[0-9]{1,10}\z/', $documento)) {
            throw new InvalidArgumentException("La cédula debe tener de 1 a 10 dígitos y no puede contener solo ceros");
        }

        return $documento;
    }

    public static function validarTelefono(mixed $valor): ?string
    {
        return TelefonoValidator::validarColombiano($valor);
    }
}

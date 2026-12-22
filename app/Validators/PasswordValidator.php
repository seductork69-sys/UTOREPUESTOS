<?php

class PasswordValidator
{
    // Lista inicial redactada para Utorepuestos. Las entradas de la lista se ofrecen bajo CC0-1.0.
    // Contiene patrones y palabras genéricas, sin datos provenientes de filtraciones.
    private const COMUNES = [
        "password", "password1", "password123", "contrasena", "contraseña",
        "contrasena123", "contraseña123", "administrador", "administrador123",
        "admin123", "admin1234", "qwertyuiop", "qwerty123", "qwerty1234",
        "bienvenido", "bienvenido123", "changeme", "letmein123",
        "colombia123", "utorepuestos", "utorepuestos123",
        "12345678", "123456789", "1234567890", "87654321", "987654321",
        "abcdefgh", "abcdefghij", "abcd1234", "iloveyou"
    ];

    public static function validar(mixed $clave): string
    {
        if (!is_string($clave) || !mb_check_encoding($clave, "UTF-8") ||
            mb_strlen($clave, "UTF-8") < 8 || strlen($clave) > 72 ||
            str_contains($clave, "\0") || trim($clave) === "") {
            throw new InvalidArgumentException("La contraseña debe tener al menos 8 caracteres y máximo 72 bytes");
        }

        $comparacion = mb_strtolower(trim($clave), "UTF-8");
        if (in_array($comparacion, self::COMUNES, true) ||
            preg_match('/\A(.{1,3})\1+\z/u', $comparacion)) {
            throw new InvalidArgumentException("Elija una contraseña menos previsible");
        }

        return $clave;
    }

    public static function validarContexto(string $clave, array $empleado): void
    {
        $comparacion = self::paraComparar($clave);
        $correo = $empleado["correo"];
        $documento = $empleado["documento"];
        foreach ([$correo, strstr($correo, '@', true), $empleado["nombre"], $documento] as $identificador) {
            if (is_string($identificador) && $identificador !== '' &&
                $comparacion === self::paraComparar($identificador)) {
                throw new InvalidArgumentException("La contraseña no debe coincidir con los datos del empleado");
            }
        }

        if (preg_match('/\A[0-9]+\z/', $comparacion) && preg_match('/\A[0-9]+\z/', $documento) &&
            ltrim($comparacion, '0') === ltrim($documento, '0')) {
            throw new InvalidArgumentException("La contraseña no debe coincidir con los datos del empleado");
        }
    }

    private static function paraComparar(string $valor): string
    {
        return preg_replace('/[\p{Zs}._-]+/u', '', mb_strtolower($valor, "UTF-8")) ?? $valor;
    }
}

<?php

class IdentificadorValidator
{
    public static function validarIntPositivo(mixed $valor, string $mensaje): int
    {
        if (
            (!is_int($valor) && !is_string($valor)) ||
            !preg_match('/\A[1-9][0-9]{0,9}\z/', (string) $valor)
        ) {
            throw new InvalidArgumentException($mensaje);
        }

        $id = filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647]
        ]);

        if ($id === false) {
            throw new InvalidArgumentException($mensaje);
        }

        return $id;
    }
}

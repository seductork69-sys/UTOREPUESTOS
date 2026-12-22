<?php

require_once __DIR__ . "/TelefonoValidator.php";
require_once __DIR__ . "/NitValidator.php";

class ProveedorValidator
{
    public static function validar(array $entrada, ?string $nitActual = null): array
    {
        $longitudes = [
            "nombre" => 100,
            "correo" => 100
        ];

        $datos = [];

        // Validar tipos, limpiar espacios y comprobar longitudes.
        foreach ($longitudes as $campo => $maximo) {

            $valor = $entrada[$campo] ?? "";

            if (!is_string($valor)) {

                throw new InvalidArgumentException(
                    "Tipo de dato invalido: " . $campo
                );
            }

            if (!mb_check_encoding($valor, "UTF-8")) {

                throw new InvalidArgumentException(
                    "Codificacion invalida: " . $campo
                );
            }

            $valor = trim($valor);

            if (mb_strlen($valor, "UTF-8") > $maximo) {

                throw new InvalidArgumentException(
                    "Longitud excedida: " . $campo
                );
            }

            $datos[$campo] = $valor;
        }

        // Validar campos obligatorios.
        if ($datos["nombre"] === "") {

            throw new InvalidArgumentException(
                "El nombre es obligatorio"
            );
        }

        // Validar correo electronico cuando se proporciona.
        if (
            $datos["correo"] !== "" &&
            !filter_var(
                $datos["correo"],
                FILTER_VALIDATE_EMAIL
            )
        ) {

            throw new InvalidArgumentException(
                "Correo electronico invalido"
            );
        }

        $datos["nit"] = NitValidator::validar($entrada["nit"] ?? null, $nitActual);
        $datos["telefono"] = TelefonoValidator::validarColombiano($entrada["telefono"] ?? null);
        $datos["correo"] = $datos["correo"] === "" ? null : $datos["correo"];

        return $datos;
    }

    // Validar identificadores.
    public static function validarId($valor): int
    {
        if (!is_string($valor) && !is_int($valor)) {

            throw new InvalidArgumentException(
                "El ID del proveedor no es valido"
            );
        }

        $id = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => 2147483647
                ]
            ]
        );

        if ($id === false) {

            throw new InvalidArgumentException(
                "El ID del proveedor no es valido"
            );
        }

        return $id;
    }

    // Validar y normalizar el estado.
    public static function validarEstado($valor): string
    {
        if (!is_string($valor)) {

            throw new InvalidArgumentException(
                "Tipo de estado invalido"
            );
        }

        $estado = strtolower(trim($valor));

        if (!in_array(
            $estado,
            ["activo", "inactivo"],
            true
        )) {

            throw new InvalidArgumentException(
                "Estado de proveedor no permitido"
            );
        }

        return ucfirst($estado);
    }
}

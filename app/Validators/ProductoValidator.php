<?php

require_once __DIR__ . "/IdentificadorValidator.php";

class ProductoValidator
{
    public static function validar(array $entrada): array
    {
        // Campos permitidos y valores predeterminados.
        $campos = [
            "codigo",
            "nombre",
            "marca",
            "referencia",
            "precio",
            "estado"
        ];

        $datos = [];

        // Validar tipos y limpiar espacios.
        foreach ($campos as $campo) {

            $valor = $entrada[$campo] ?? "";

            if (!is_string($valor)) {

                throw new InvalidArgumentException(
                    "Tipo de dato invalido: " . $campo
                );
            }

            $datos[$campo] = trim($valor);
        }

        // Validar campos obligatorios.
        if (
            $datos["codigo"] === "" ||
            $datos["nombre"] === "" ||
            $datos["estado"] === ""
        ) {
            throw new InvalidArgumentException(
                "Complete los campos obligatorios"
            );
        }

        // Longitudes permitidas por MariaDB.
        $longitudes = [
            "codigo" => 20,
            "nombre" => 100,
            "marca" => 50,
            "referencia" => 50,
            "estado" => 20
        ];

        foreach ($longitudes as $campo => $maximo) {

            if (mb_strlen($datos[$campo], "UTF-8") > $maximo) {

                throw new InvalidArgumentException(
                    "Longitud excedida: " . $campo
                );
            }
        }

        // Validar y normalizar el estado.
        $estado = strtolower($datos["estado"]);

        if (!in_array($estado, ["activo", "inactivo"], true)) {

            throw new InvalidArgumentException(
                "Estado no permitido"
            );
        }

        $datos["estado"] = ucfirst($estado);

        // Validar precio.
        if (
            !preg_match(
                '/^\d{1,8}(\.\d{1,2})?\z/',
                $datos["precio"]
            ) ||
            $datos["precio"] <= 0
        ) {
            throw new InvalidArgumentException(
                "Precio invalido"
            );
        }

        return $datos;
    }

    public static function validarId(mixed $valor): int
    {
        return IdentificadorValidator::validarIntPositivo(
            $valor,
            "El ID del producto no es valido"
        );
    }
}

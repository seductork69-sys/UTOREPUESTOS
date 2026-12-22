<?php

require_once __DIR__ . "/ProductoValidator.php";

class InventarioValidator
{
    public static function validar(
        array $entrada
    ): array
    {
        // Validar el identificador del producto.
        $idProducto = ProductoValidator::validarId(
            $entrada["id_producto"] ?? ""
        );

        // Obtener el stock minimo.
        $valor = $entrada["stock_minimo"] ?? null;

        if (!is_string($valor) && !is_int($valor)) {

            throw new InvalidArgumentException(
                "Stock minimo invalido"
            );
        }

        $stockMinimo = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 0,
                    "max_range" => 2147483647
                ]
            ]
        );

        if ($stockMinimo === false) {

            throw new InvalidArgumentException(
                "Stock minimo invalido"
            );
        }

        // Validar la ubicacion.
        $ubicacion = $entrada["ubicacion"] ?? "";

        if (!is_string($ubicacion)) {

            throw new InvalidArgumentException(
                "Ubicacion invalida"
            );
        }

        $ubicacion = trim($ubicacion);

        if (mb_strlen($ubicacion, "UTF-8") > 50) {

            throw new InvalidArgumentException(
                "Ubicacion demasiado larga"
            );
        }

        return [
            "id_producto" => $idProducto,
            "stock_minimo" => $stockMinimo,
            "ubicacion" => $ubicacion === ""
                ? null
                : $ubicacion
        ];
    }
}
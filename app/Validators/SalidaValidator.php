<?php

class SalidaValidator
{
    public static function validar(array $datos): array
    {
        // Validar los tipos de datos.

        foreach (["id_inventario", "cantidad"] as $campo) {

            $valor = $datos[$campo] ?? null;

            if (!is_int($valor) && !is_string($valor)) {

                throw new InvalidArgumentException(
                    "Tipo de dato invalido: " . $campo
                );
            }
        }

        // Validar identificador del inventario.

        $idInventario = filter_var(
            $datos["id_inventario"],
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => 2147483647
                ]
            ]
        );

        if ($idInventario === false) {

            throw new InvalidArgumentException(
                "El ID del inventario no es valido"
            );
        }

        // Validar cantidad solicitada.

        $cantidad = filter_var(
            $datos["cantidad"],
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => 2147483647
                ]
            ]
        );

        if ($cantidad === false) {

            throw new InvalidArgumentException(
                "La cantidad debe ser un entero positivo"
            );
        }

        // Validar motivo.

        $motivo = $datos["motivo"] ?? null;

        if (!is_string($motivo)) {

            throw new InvalidArgumentException(
                "El motivo es obligatorio"
            );
        }

        $motivo = trim($motivo);

        if (
            $motivo === "" ||
            mb_strlen($motivo, "UTF-8") > 255
        ) {

            throw new InvalidArgumentException(
                "Motivo invalido"
            );
        }

        return [
            "id_inventario" => $idInventario,
            "cantidad" => $cantidad,
            "motivo" => $motivo
        ];
    }
}

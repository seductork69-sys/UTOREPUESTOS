<?php

require_once __DIR__ . "/FechaInventarioValidator.php";

class EntradaValidator
{
    public static function validar(array $datos): array
    {
      // Rechazar booleanos y otros tipos no permitidos.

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
            $datos["id_inventario"] ?? null,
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

        // Validar cantidad recibida.

        $cantidad = filter_var(
            $datos["cantidad"] ?? null,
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

        // Validar costo unitario.

        $costo = $datos["costo_unitario"] ?? null;

        if (!is_string($costo) && !is_int($costo)) {

            throw new InvalidArgumentException(
                "Costo unitario invalido"
            );
        }

        $costo = trim((string) $costo);

        if (
            !preg_match(
                '/\A[0-9]{1,8}(\.[0-9]{1,2})?\z/',
                $costo
            ) ||
            (float) $costo <= 0
        ) {

            throw new InvalidArgumentException(
                "Costo unitario invalido"
            );
        }

        // Validar fecha de recepcion.

        $fecha = $datos["fecha_recepcion"] ?? null;

        if (
            !is_string($fecha) ||
            !preg_match(
                '/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/',
                $fecha
            )
        ) {

            throw new InvalidArgumentException(
                "Fecha de recepcion invalida"
            );
        }

        $fechaValidada = DateTime::createFromFormat(
            "!Y-m-d",
            $fecha
        );

        if (
            $fechaValidada === false ||
            $fechaValidada->format("Y-m-d") !== $fecha ||
            $fecha < "1000-01-01"
        ) {

            throw new InvalidArgumentException(
                "Fecha de recepcion invalida"
            );
        }

        FechaInventarioValidator::exigirNoFutura($fecha);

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

        // Retornar los datos validados.

        return [
            "id_inventario" => $idInventario,
            "cantidad" => $cantidad,
            "costo_unitario" => $costo,
            "fecha_recepcion" => $fecha,
            "motivo" => $motivo
        ];
    }
}

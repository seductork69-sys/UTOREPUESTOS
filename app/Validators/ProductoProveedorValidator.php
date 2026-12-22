<?php

declare(strict_types=1);

class ProductoProveedorValidator
{
    private const MAX_INT = 2147483647;

    // ========================================
    // VALIDAR IDENTIFICADOR
    // ========================================

    public static function validarId(
        mixed $valor,
        string $campo = "ID"
    ): int {

        if (!is_int($valor) && !is_string($valor)) {

            throw new InvalidArgumentException(
                "$campo debe ser un entero positivo"
            );
        }

        $valor = trim((string) $valor);

        if (!preg_match('/^[1-9][0-9]*$/D', $valor)) {

            throw new InvalidArgumentException(
                "$campo debe ser un entero positivo"
            );
        }

        $id = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => self::MAX_INT
                ]
            ]
        );

        if ($id === false) {

            throw new InvalidArgumentException(
                "$campo fuera del rango permitido"
            );
        }

        return $id;
    }

    // ========================================
    // VALIDAR PRECIO DE REFERENCIA
    // ========================================

    public static function validarPrecio(
        mixed $valor
    ): ?string {

        if ($valor === null) {

            return null;
        }

        if (!is_string($valor) && !is_int($valor)) {

            throw new InvalidArgumentException(
                "El precio debe ser una cadena decimal"
            );
        }

        $valor = trim((string) $valor);

        if ($valor === "") {

            return null;
        }

        if (
            !preg_match(
                '/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D',
                $valor
            )
        ) {

            throw new InvalidArgumentException(
                "Precio invalido. Maximo 8 enteros y 2 decimales"
            );
        }

        $partes = explode(".", $valor, 2);

        $entero = ltrim($partes[0], "0");

        if ($entero === "") {

            $entero = "0";
        }

        $decimal = str_pad(
            $partes[1] ?? "",
            2,
            "0"
        );

        return $entero . "." . $decimal;
    }

    // ========================================
    // VALIDAR TIEMPO DE ENTREGA
    // ========================================

    public static function validarTiempoEntrega(
        mixed $valor
    ): ?int {

        if ($valor === null) {

            return null;
        }

        if (!is_int($valor) && !is_string($valor)) {

            throw new InvalidArgumentException(
                "El tiempo de entrega debe ser entero"
            );
        }

        $valor = trim((string) $valor);

        if ($valor === "") {

            return null;
        }

        if (
            !preg_match(
                '/^(0|[1-9][0-9]*)$/D',
                $valor
            )
        ) {

            throw new InvalidArgumentException(
                "El tiempo debe ser un entero no negativo"
            );
        }

        $tiempo = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 0,
                    "max_range" => self::MAX_INT
                ]
            ]
        );

        if ($tiempo === false) {

            throw new InvalidArgumentException(
                "Tiempo de entrega fuera del rango permitido"
            );
        }

        return $tiempo;
    }

    // ========================================
    // VALIDAR ESTADO
    // ========================================

    public static function validarEstado(
        mixed $valor
    ): string {

        if (!is_string($valor)) {

            throw new InvalidArgumentException(
                "Estado invalido"
            );
        }

        $estado = strtolower(trim($valor));

        return match ($estado) {

            "activo" => "Activo",

            "inactivo" => "Inactivo",

            default => throw new InvalidArgumentException(
                "Estado no permitido"
            )
        };
    }

    // ========================================
    // VALIDAR CLAVE PRIMARIA COMPUESTA
    // ========================================

    public static function validarIdentificadores(
        array $datos
    ): array {

        return [

            "id_producto" => self::validarId(
                $datos["id_producto"] ?? null,
                "ID del producto"
            ),

            "id_proveedor" => self::validarId(
                $datos["id_proveedor"] ?? null,
                "ID del proveedor"
            )
        ];
    }

    // ========================================
    // VALIDAR ASOCIACION COMPLETA
    // ========================================

    public static function validarDatos(
        array $datos
    ): array {

        $identificadores =
            self::validarIdentificadores($datos);

        return [

            "id_producto" =>
                $identificadores["id_producto"],

            "id_proveedor" =>
                $identificadores["id_proveedor"],

            "precio_referencia" =>
                self::validarPrecio(
                    $datos["precio_referencia"] ?? null
                ),

            "tiempo_entrega_dias" =>
                self::validarTiempoEntrega(
                    $datos["tiempo_entrega_dias"] ?? null
                )
        ];
    }
}
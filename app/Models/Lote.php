<?php

class Lote
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Crear un lote mediante una entrada manual.
    public function crear(array $datos): int
    {
        $sql = "INSERT INTO lote_inventario
                    (
                        Id_inventario,
                        Id_detalle_recepcion,
                        Fecha_recepcion,
                        Cantidad_inicial,
                        Costo_Unitario,
                        Origen
                    )
                VALUES (?, NULL, ?, ?, ?, 'MANUAL')";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "isis",
                $datos["id_inventario"],
                $datos["fecha_recepcion"],
                $datos["cantidad"],
                $datos["costo_unitario"]
            );

            $consulta->execute();

            return (int) $this->conexion->insert_id;

        } finally {

            $consulta->close();
        }
    }

    // Consultar los lotes de un inventario.
    public function listarPorInventario(int $id): array
    {
        $sql = "SELECT
                    Id_lote AS id_lote,
                    Id_producto AS id_producto,
                    Id_inventario AS id_inventario,
                    Fecha_recepcion AS fecha_recepcion,
                    Cantidad_inicial AS cantidad_inicial,
                    Costo_Unitario AS costo_unitario,
                    Origen AS origen,
                    Stock_actual AS stock_actual,
                    Cantidad_inicial * Costo_Unitario AS valor_inicial,
                    Stock_actual * Costo_Unitario AS valor_actual
                FROM vista_stock_lotes
                WHERE Id_inventario = ?
                ORDER BY Fecha_recepcion ASC,
                         Id_lote ASC";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $id);

            $consulta->execute();

            $resultado = $consulta->get_result();

            return $resultado->fetch_all(MYSQLI_ASSOC);

        } finally {

            $consulta->close();
        }
    }
        // Bloquear los lotes durante una transaccion.

    public function bloquearPorInventario(int $id): array
    {
        $sql = "SELECT
                    Id_lote AS id_lote
                FROM lote_inventario
                WHERE Id_inventario = ?
                ORDER BY Fecha_recepcion ASC,
                         Id_lote ASC
                FOR UPDATE";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $id);

            $consulta->execute();

            return $consulta
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC);

        } finally {

            $consulta->close();
        }
    }

    // Consultar existencias disponibles en orden FIFO.

    public function listarDisponibles(int $id): array
    {
        $sql = "SELECT
                    Id_lote AS id_lote,
                    Id_inventario AS id_inventario,
                    Fecha_recepcion AS fecha_recepcion,
                    Costo_Unitario AS costo_unitario,
                    Stock_actual AS stock_actual
                FROM vista_stock_lotes
                WHERE Id_inventario = ?
                AND Stock_actual > 0
                ORDER BY Fecha_recepcion ASC,
                         Id_lote ASC";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $id);

            $consulta->execute();

            return $consulta
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC);

        } finally {

            $consulta->close();
        }
    }

    // Obtener el resumen de valoracion de un inventario.

public function obtenerValoracion(int $id): array
{
    $sql = "
        SELECT
            COUNT(*) AS total_lotes,

            COALESCE(SUM(
                CASE
                    WHEN Stock_actual > 0 THEN 1
                    ELSE 0
                END
            ), 0) AS lotes_disponibles,

            COALESCE(SUM(
                CASE
                    WHEN Stock_actual = 0 THEN 1
                    ELSE 0
                END
            ), 0) AS lotes_agotados,

            COALESCE(
                SUM(Cantidad_inicial), 0
            ) AS unidades_iniciales,

            COALESCE(
                SUM(Stock_actual), 0
            ) AS unidades_disponibles,

            COALESCE(
                SUM(Cantidad_inicial * Costo_Unitario),
                0.00
            ) AS valor_inicial,

            COALESCE(
                SUM(Stock_actual * Costo_Unitario),
                0.00
            ) AS valor_actual

        FROM vista_stock_lotes

        WHERE Id_inventario = ?
    ";

    $consulta = $this->conexion->prepare($sql);

    try {

        $consulta->bind_param("i", $id);

        $consulta->execute();

        $resultado = $consulta->get_result();

        return $resultado->fetch_assoc();

    } finally {

        $consulta->close();
    }
}
}
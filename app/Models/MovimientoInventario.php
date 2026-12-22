<?php

class MovimientoInventario
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Registrar una salida manual de mercancia.

    public function registrarSalida(
        int $idLote,
        int $idEmpleado,
        int $cantidad,
        string $motivo
    ): int
    {
        $sql = "INSERT INTO movimiento_inventario
                (
                    Id_lote,
                    Id_empleado,
                    Tipo,
                    Cantidad,
                    Fecha,
                    Motivo,
                    Tipo_origen,
                    Id_origen
                )
                VALUES (
                    ?,
                    ?,
                    'SALIDA',
                    ?,
                    CURRENT_TIMESTAMP,
                    ?,
                    'MANUAL',
                    NULL
                )";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "iiis",
                $idLote,
                $idEmpleado,
                $cantidad,
                $motivo
            );

            $consulta->execute();

            return (int) $this->conexion->insert_id;

        } finally {

            $consulta->close();
        }
    }

    // Consultar los movimientos de un lote.

    public function listarPorLote(int $idLote): array
    {
        $sql = "SELECT
                    Id_movimiento AS id_movimiento,
                    Id_lote AS id_lote,
                    Id_empleado AS id_empleado,
                    Tipo AS tipo,
                    Cantidad AS cantidad,
                    Fecha AS fecha,
                    Motivo AS motivo,
                    Tipo_origen AS tipo_origen,
                    Id_origen AS id_origen
                FROM movimiento_inventario
                WHERE Id_lote = ?
                ORDER BY Fecha ASC,
                         Id_movimiento ASC";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $idLote);

            $consulta->execute();

            return $consulta
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC);

        } finally {

            $consulta->close();
        }
    }
}

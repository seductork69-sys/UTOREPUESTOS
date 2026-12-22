<?php

class Historial
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Consultar el historial de un inventario.

    public function obtenerPorInventario(
        int $idInventario
    ): array
    {
        $sql = "
            SELECT
                fuente,
                id_registro,
                id_inventario,
                id_lote,
                tipo,
                cantidad,
                fecha,
                motivo,
                id_empleado,
                responsable,
                origen
            FROM vista_historial_movimientos

            WHERE id_inventario = ?

            ORDER BY
                fecha DESC,
                fuente,
                id_registro DESC
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param("i", $idInventario);

            $stmt->execute();

            $resultado = $stmt->get_result();

            return $resultado->fetch_all(MYSQLI_ASSOC);

        } finally {

            $stmt->close();
        }
    }

    // Consultar las existencias actuales.

    public function obtenerStock(
        int $idInventario
    ): ?array
    {
        $sql = "
            SELECT
                Id_inventario AS id_inventario,
                Id_producto AS id_producto,
                Stock_minimo AS stock_minimo,
                Ubicacion AS ubicacion,
                Stock_actual AS stock_actual

            FROM vista_stock_producto

            WHERE Id_inventario = ?
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param("i", $idInventario);

            $stmt->execute();

            $resultado = $stmt->get_result();

            return $resultado->fetch_assoc();

        } finally {

            $stmt->close();
        }
    }
}

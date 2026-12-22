<?php

declare(strict_types=1);

class DetalleCompra
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    private const CAMPOS = '
        dc.Id_detalle_compra AS id_detalle_compra,
        dc.Id_compra AS id_compra,
        dc.Id_producto AS id_producto,
        dc.Cantidad_solicitada AS cantidad_solicitada,
        CAST(dc.Precio_unitario AS CHAR) AS precio_unitario,
        CAST(dc.Subtotal AS CHAR) AS subtotal';

    private static function normalizar(array $fila): array
    {
        foreach (['id_detalle_compra', 'id_compra', 'id_producto', 'cantidad_solicitada'] as $campo) {
            $fila[$campo] = (int) $fila[$campo];
        }
        $fila['precio_unitario'] = (string) $fila['precio_unitario'];
        $fila['subtotal'] = (string) $fila['subtotal'];
        return $fila;
    }

    // Lectura para la consulta de una orden, dentro del snapshot del servicio.
    public function listarPorCompra(int $idCompra): array
    {
        $sql = 'SELECT ' . self::CAMPOS . ',
                    p.Codigo AS codigo_producto,
                    p.Nombre AS nombre_producto,
                    cr.Cantidad_aceptada_acumulada AS cantidad_aceptada
                FROM detalle_compra dc
                INNER JOIN producto p ON p.Id_producto = dc.Id_producto
                LEFT JOIN control_recepcion_compra cr
                    ON cr.Id_detalle_compra = dc.Id_detalle_compra
                WHERE dc.Id_compra = ?
                ORDER BY dc.Id_detalle_compra';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idCompra);
            $stmt->execute();
            $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            foreach ($filas as &$fila) {
                $fila = self::normalizar($fila);
                if ($fila['cantidad_aceptada'] === null) {
                    throw new UnexpectedValueException('Detalle sin control auxiliar');
                }
                $aceptada = (int) $fila['cantidad_aceptada'];
                if ($aceptada < 0 || $aceptada > $fila['cantidad_solicitada']) {
                    throw new UnexpectedValueException('Control auxiliar inconsistente');
                }
                $fila['cantidad_aceptada'] = $aceptada;
                $fila['cantidad_pendiente'] = $fila['cantidad_solicitada'] - $aceptada;
            }
            unset($fila);
            return $filas;
        } finally {
            $stmt->close();
        }
    }

    // Lectura actual: el servicio debe haber bloqueado primero la cabecera.
    public function bloquearPorCompra(int $idCompra): array
    {
        $sql = 'SELECT ' . self::CAMPOS . '
                FROM detalle_compra dc WHERE dc.Id_compra = ?
                ORDER BY dc.Id_detalle_compra FOR UPDATE';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idCompra);
            $stmt->execute();
            return array_map([self::class, 'normalizar'],
                $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        } finally {
            $stmt->close();
        }
    }

    // Solo consultar el control; su mantenimiento pertenece a MariaDB.
    // El servicio debe verificar previamente la pertenencia del detalle.
    public function bloquearControl(int $idDetalle): ?int
    {
        $sql = 'SELECT Cantidad_aceptada_acumulada
                FROM control_recepcion_compra
                WHERE Id_detalle_compra = ? FOR UPDATE';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idDetalle);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc();
            return $fila === null ? null : (int) $fila['Cantidad_aceptada_acumulada'];
        } finally {
            $stmt->close();
        }
    }

    // Precio y subtotal deben llegar normalizados y calculados por el servidor.
    public function crear(
        int $idCompra,
        int $idProducto,
        int $cantidad,
        string $precioUnitario,
        string $subtotal
    ): int {
        $sql = 'INSERT INTO detalle_compra
                (Id_compra, Id_producto, Cantidad_solicitada, Precio_unitario, Subtotal)
                VALUES (?, ?, ?, ?, ?)';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('iiiss', $idCompra, $idProducto, $cantidad,
                $precioUnitario, $subtotal);
            $stmt->execute();
            return (int) $stmt->insert_id;
        } finally {
            $stmt->close();
        }
    }

    // No modifica el producto ni permite mover un detalle a otra orden.
    // Cero filas modificadas tambien puede significar datos iguales.
    public function actualizar(
        int $idCompra,
        int $idDetalle,
        int $cantidad,
        string $precioUnitario,
        string $subtotal
    ): int {
        $sql = 'UPDATE detalle_compra
                SET Cantidad_solicitada = ?, Precio_unitario = ?, Subtotal = ?
                WHERE Id_compra = ? AND Id_detalle_compra = ?';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('issii', $cantidad, $precioUnitario, $subtotal,
                $idCompra, $idDetalle);
            $stmt->execute();
            return $stmt->affected_rows;
        } finally {
            $stmt->close();
        }
    }

    // Solo detalles pendientes: el servicio y los triggers lo verifican.
    // La FK elimina el control asociado; PHP no lo borra manualmente.
    public function eliminar(int $idCompra, int $idDetalle): bool
    {
        $sql = 'DELETE FROM detalle_compra
                WHERE Id_compra = ? AND Id_detalle_compra = ?';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('ii', $idCompra, $idDetalle);
            $stmt->execute();
            return $stmt->affected_rows === 1;
        } finally {
            $stmt->close();
        }
    }
}

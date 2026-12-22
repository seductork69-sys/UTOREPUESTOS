<?php

declare(strict_types=1);

/** Persistencia de detalles; los triggers mantienen control y lotes. */
final class DetalleRecepcion
{
    public function __construct(private mysqli $conexion)
    {
    }

    // Solo dentro de la transaccion del servicio, con orden y controles
    // bloqueados. Los triggers generan el lote y actualizan los acumulados.
    public function crear(
        int $idRecepcion,
        int $idDetalleCompra,
        int $recibida,
        int $aceptada,
        int $rechazada
    ): int {
        $sql = 'INSERT INTO detalle_recepcion
                    (Id_recepcion, Id_detalle_compra, Cantidad_recibida,
                     Cantidad_aceptada, Cantidad_rechazada)
                VALUES (?, ?, ?, ?, ?)';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('iiiii', $idRecepcion, $idDetalleCompra,
                $recibida, $aceptada, $rechazada);
            $stmt->execute();
            return (int) $stmt->insert_id;
        } finally {
            $stmt->close();
        }
    }

    // Lectura consistente dentro del snapshot READ ONLY del servicio.
    // LEFT JOIN permite detectar lotes faltantes sin ocultar detalles.
    // Los campos auxiliares de integridad se retiran de la proyeccion publica.
    public function listarPorRecepcion(int $idRecepcion): array
    {
        $sql = 'SELECT dr.Id_detalle_recepcion AS id_detalle_recepcion,
                       dr.Id_detalle_compra AS id_detalle_compra,
                       dc.Id_producto AS id_producto,
                       p.Codigo AS codigo_producto, p.Nombre AS nombre_producto,
                       dr.Cantidad_recibida AS cantidad_recibida,
                       dr.Cantidad_aceptada AS cantidad_aceptada,
                       dr.Cantidad_rechazada AS cantidad_rechazada,
                       CAST(dc.Precio_unitario AS CHAR) AS precio_unitario,
                       l.Id_lote AS id_lote, l.Id_inventario AS id_inventario,
                       rc.Id_compra AS compra_recepcion, dc.Id_compra AS compra_detalle,
                       rc.Fecha AS fecha_recepcion, l.Fecha_recepcion AS fecha_lote,
                       l.Cantidad_inicial AS cantidad_lote,
                       CAST(l.Costo_Unitario AS CHAR) AS costo_lote,
                       l.Origen AS origen_lote, i.Id_producto AS producto_lote
                FROM detalle_recepcion dr
                INNER JOIN recepcion_compra rc ON rc.Id_recepcion = dr.Id_recepcion
                INNER JOIN detalle_compra dc ON dc.Id_detalle_compra = dr.Id_detalle_compra
                INNER JOIN producto p ON p.Id_producto = dc.Id_producto
                LEFT JOIN lote_inventario l ON l.Id_detalle_recepcion = dr.Id_detalle_recepcion
                LEFT JOIN inventario i ON i.Id_inventario = l.Id_inventario
                WHERE dr.Id_recepcion = ? ORDER BY dr.Id_detalle_compra';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idRecepcion);
            $stmt->execute();
            $resultado = $stmt->get_result();
            try {
                $filas = $resultado->fetch_all(MYSQLI_ASSOC);
                $vistos = [];
                foreach ($filas as &$fila) {
                    $fila = self::normalizarDetalle($fila);
                    $id = $fila['id_detalle_compra'];
                    if (isset($vistos[$id])) {
                        throw new UnexpectedValueException('Detalle de recepcion duplicado');
                    }
                    $vistos[$id] = true;
                }
                unset($fila);
                return $filas;
            } finally {
                $resultado->free();
            }
        } finally {
            $stmt->close();
        }
    }

    private static function normalizarDetalle(array $fila): array
    {
        foreach (['id_detalle_recepcion', 'id_detalle_compra', 'id_producto',
                  'cantidad_recibida', 'cantidad_aceptada', 'cantidad_rechazada'] as $campo) {
            $fila[$campo] = (int) $fila[$campo];
        }
        $fila['precio_unitario'] = (string) $fila['precio_unitario'];
        foreach (['id_lote', 'id_inventario'] as $campo) {
            $fila[$campo] = $fila[$campo] === null ? null : (int) $fila[$campo];
        }
        if ((int) $fila['compra_recepcion'] !== (int) $fila['compra_detalle'] ||
            $fila['cantidad_recibida'] <= 0 || $fila['cantidad_aceptada'] < 0 ||
            $fila['cantidad_rechazada'] < 0 || $fila['cantidad_recibida'] !==
            $fila['cantidad_aceptada'] + $fila['cantidad_rechazada']) {
            throw new UnexpectedValueException('Detalle de recepcion inconsistente');
        }
        if ($fila['cantidad_aceptada'] === 0) {
            if ($fila['id_lote'] !== null || $fila['id_inventario'] !== null) {
                throw new UnexpectedValueException('Rechazo total con lote');
            }
        } elseif ($fila['id_lote'] === null || $fila['id_lote'] <= 0 ||
                  $fila['id_inventario'] === null || $fila['id_inventario'] <= 0 ||
                  $fila['producto_lote'] === null ||
                  (int) $fila['producto_lote'] !== $fila['id_producto'] ||
                  (int) $fila['cantidad_lote'] !== $fila['cantidad_aceptada'] ||
                  $fila['fecha_lote'] !== $fila['fecha_recepcion'] ||
                  $fila['costo_lote'] !== $fila['precio_unitario'] ||
                  $fila['origen_lote'] !== 'COMPRA') {
            throw new UnexpectedValueException('Lote de recepcion inconsistente');
        }
        foreach (['compra_recepcion', 'compra_detalle', 'fecha_recepcion', 'fecha_lote',
                  'cantidad_lote', 'costo_lote', 'origen_lote', 'producto_lote'] as $campo) {
            unset($fila[$campo]);
        }
        return $fila;
    }

    // Lectura actual para verificar el efecto de los triggers tras INSERT.
    // No consulta el stock actual: el servicio contrasta los datos originales.
    public function buscarLotePorDetalle(int $idDetalleRecepcion): ?array
    {
        $sql = 'SELECT Id_lote AS id_lote, Id_inventario AS id_inventario,
                       Id_detalle_recepcion AS id_detalle_recepcion,
                       Fecha_recepcion AS fecha_recepcion,
                       Cantidad_inicial AS cantidad_inicial,
                       CAST(Costo_Unitario AS CHAR) AS costo_unitario,
                       Origen AS origen
                FROM lote_inventario WHERE Id_detalle_recepcion = ? FOR UPDATE';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idDetalleRecepcion);
            $stmt->execute();
            $resultado = $stmt->get_result();
            try {
                $fila = $resultado->fetch_assoc();
                if ($fila === null) {
                    return null;
                }
                if ($resultado->fetch_assoc() !== null) {
                    throw new UnexpectedValueException('Mas de un lote para el detalle');
                }
                foreach (['id_lote', 'id_inventario', 'id_detalle_recepcion', 'cantidad_inicial'] as $campo) {
                    $fila[$campo] = (int) $fila[$campo];
                }
                $fila['costo_unitario'] = (string) $fila['costo_unitario'];
                return $fila;
            } finally {
                $resultado->free();
            }
        } finally {
            $stmt->close();
        }
    }

    // Solo en transaccion propia; el servicio llama en orden de producto.
    // RN-COMP-049: no filtrar por estado comercial ni reactivar productos.
    public function bloquearInventarioPorProducto(int $idProducto): ?int
    {
        $stmt = $this->conexion->prepare(
            'SELECT Id_inventario AS id_inventario FROM inventario WHERE Id_producto = ? FOR UPDATE'
        );
        try {
            $stmt->bind_param('i', $idProducto);
            $stmt->execute();
            $resultado = $stmt->get_result();
            try {
                $fila = $resultado->fetch_assoc();
                return $fila === null ? null : (int) $fila['id_inventario'];
            } finally {
                $resultado->free();
            }
        } finally {
            $stmt->close();
        }
    }
}

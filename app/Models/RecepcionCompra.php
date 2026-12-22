<?php

declare(strict_types=1);

/** Persistencia de cabeceras; RecepcionService posee la transaccion. */
final class RecepcionCompra
{
    public function __construct(private mysqli $conexion)
    {
    }

    // Proyeccion publica: sin UUID, hash, correo ni otros datos de contacto.
    private const RESUMEN = '
        SELECT rc.Id_recepcion AS id_recepcion,
               rc.Id_compra AS id_compra,
               rc.Id_empleado AS id_empleado,
               u.Nombre AS nombre_responsable,
               rc.Fecha AS fecha,
               rc.Observacion AS observacion,
               (SELECT COUNT(*) FROM detalle_recepcion dr
                WHERE dr.Id_recepcion = rc.Id_recepcion) AS total_detalles
        FROM recepcion_compra rc
        INNER JOIN empleado e ON e.Id_usuario = rc.Id_empleado
        INNER JOIN usuario u ON u.Id_usuario = e.Id_usuario';

    private static function normalizar(array $fila): array
    {
        foreach (['id_recepcion', 'id_compra', 'id_empleado', 'total_detalles'] as $campo) {
            $fila[$campo] = (int) $fila[$campo];
        }
        return $fila;
    }

    // Uso interno exclusivo del servicio. Lectura no bloqueante: la fila es
    // inmutable. El servicio controla el snapshot y resuelve carreras de UUID.
    // No devolver este resultado directamente por HTTP.
    public function buscarPorClave(string $clave): ?array
    {
        $sql = 'SELECT Id_recepcion AS id_recepcion, Id_compra AS id_compra,
                       Id_empleado AS id_empleado, Hash_solicitud AS hash_solicitud
                FROM recepcion_compra WHERE Clave_idempotencia = ?';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('s', $clave);
            $stmt->execute();
            $resultado = $stmt->get_result();
            try {
                $fila = $resultado->fetch_assoc();
                if ($fila === null) {
                    return null;
                }
                foreach (['id_recepcion', 'id_compra', 'id_empleado'] as $campo) {
                    $fila[$campo] = (int) $fila[$campo];
                }
                return $fila;
            } finally {
                $resultado->free();
            }
        } finally {
            $stmt->close();
        }
    }

    public function buscarPorId(int $idRecepcion): ?array
    {
        $stmt = $this->conexion->prepare(self::RESUMEN . ' WHERE rc.Id_recepcion = ?');
        try {
            $stmt->bind_param('i', $idRecepcion);
            $stmt->execute();
            $resultado = $stmt->get_result();
            try {
                $fila = $resultado->fetch_assoc();
                return $fila === null ? null : self::normalizar($fila);
            } finally {
                $resultado->free();
            }
        } finally {
            $stmt->close();
        }
    }

    // Listar y contar dentro del mismo snapshot de lectura del servicio.
    public function listarPorCompra(int $idCompra, int $limite = 25, int $desplazamiento = 0): array
    {
        if ($limite < 1 || $limite > 100 || $desplazamiento < 0) {
            throw new InvalidArgumentException('Paginacion invalida');
        }
        $sql = self::RESUMEN . ' WHERE rc.Id_compra = ?' .
            ' ORDER BY rc.Fecha DESC, rc.Id_recepcion DESC LIMIT ? OFFSET ?';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('iii', $idCompra, $limite, $desplazamiento);
            $stmt->execute();
            $resultado = $stmt->get_result();
            try {
                return array_map([self::class, 'normalizar'], $resultado->fetch_all(MYSQLI_ASSOC));
            } finally {
                $resultado->free();
            }
        } finally {
            $stmt->close();
        }
    }

    public function contarPorCompra(int $idCompra): int
    {
        $stmt = $this->conexion->prepare(
            'SELECT COUNT(*) AS cantidad FROM recepcion_compra WHERE Id_compra = ?'
        );
        try {
            $stmt->bind_param('i', $idCompra);
            $stmt->execute();
            $resultado = $stmt->get_result();
            try {
                $fila = $resultado->fetch_assoc();
                if ($fila === null) {
                    throw new UnexpectedValueException('Conteo de recepciones inconsistente');
                }
                return (int) $fila['cantidad'];
            } finally {
                $resultado->free();
            }
        } finally {
            $stmt->close();
        }
    }

    // Solo dentro de una transaccion propia del servicio, con orden bloqueada,
    // actor autorizado y datos normalizados. Un error SQL 1062 se propaga.
    public function crear(
        int $idCompra,
        int $idEmpleado,
        string $fecha,
        ?string $observacion,
        string $clave,
        string $hash
    ): int {
        $sql = 'INSERT INTO recepcion_compra
                    (Id_compra, Id_empleado, Fecha, Observacion, Clave_idempotencia, Hash_solicitud)
                VALUES (?, ?, ?, ?, ?, ?)';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('iissss', $idCompra, $idEmpleado, $fecha, $observacion, $clave, $hash);
            $stmt->execute();
            return (int) $stmt->insert_id;
        } finally {
            $stmt->close();
        }
    }

    // El servicio calcula el estado usando todos los controles bloqueados.
    // Si no cambia, no llama a este metodo (incluido rechazo total).
    // La condicion protege el estado previo; el trigger valida los acumulados.
    public function actualizarEstadoCompra(int $idCompra, string $anterior, string $nuevo): bool
    {
        if (!(($anterior === 'CONFIRMADA' && in_array($nuevo, ['PARCIAL', 'RECIBIDA'], true)) ||
              ($anterior === 'PARCIAL' && $nuevo === 'RECIBIDA'))) {
            throw new InvalidArgumentException('Transicion de recepcion invalida');
        }
        $stmt = $this->conexion->prepare(
            'UPDATE compra SET Estado = ? WHERE Id_compra = ? AND BINARY Estado = BINARY ?'
        );
        try {
            $stmt->bind_param('sis', $nuevo, $idCompra, $anterior);
            $stmt->execute();
            return $stmt->affected_rows === 1;
        } finally {
            $stmt->close();
        }
    }
}

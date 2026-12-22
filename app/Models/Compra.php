<?php

declare(strict_types=1);

/** Persistencia de cabeceras. El servicio posee la transaccion y las reglas. */
class Compra
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Proyeccion de lectura: sin contactos, credenciales ni datos de sesion.
    // Los importes DECIMAL salen como cadenas, incluso en ordenes vacias.
    private const RESUMEN = "
        SELECT c.Id_compra AS id_compra,
               c.Id_proveedor AS id_proveedor,
               pr.Nombre AS nombre_proveedor,
               c.Id_empleado AS id_empleado,
               u.Nombre AS nombre_creador,
               c.Fecha AS fecha,
               c.Estado AS estado,
               COALESCE(d.total_detalles, 0) AS total_detalles,
               CAST(COALESCE(d.total, 0.00) AS CHAR) AS total
        FROM compra c
        INNER JOIN proveedor pr ON pr.Id_proveedor = c.Id_proveedor
        INNER JOIN empleado e ON e.Id_usuario = c.Id_empleado
        INNER JOIN usuario u ON u.Id_usuario = e.Id_usuario
        LEFT JOIN (
            SELECT Id_compra, COUNT(*) AS total_detalles,
                   SUM(Subtotal) AS total
            FROM detalle_compra
            GROUP BY Id_compra
        ) d ON d.Id_compra = c.Id_compra
    ";

    private const FILTROS = "
        WHERE (? IS NULL OR BINARY c.Estado = BINARY ?)
          AND (? IS NULL OR c.Id_proveedor = ?)
    ";

    private static function normalizarResumen(array $fila): array
    {
        foreach (['id_compra', 'id_proveedor', 'id_empleado', 'total_detalles'] as $campo) {
            $fila[$campo] = (int) $fila[$campo];
        }
        $fila['total'] = (string) $fila['total'];
        return $fila;
    }

    // Listar y contar deben compartir un snapshot cuando se devuelven juntos.
    public function listar(
        ?string $estado = null,
        ?int $idProveedor = null,
        int $limite = 25,
        int $desplazamiento = 0
    ): array {
        if ($limite < 1 || $limite > 100 || $desplazamiento < 0) {
            throw new InvalidArgumentException('Paginacion invalida');
        }

        $sql = self::RESUMEN . self::FILTROS .
            ' ORDER BY c.Fecha DESC, c.Id_compra DESC LIMIT ? OFFSET ?';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('ssiiii', $estado, $estado,
                $idProveedor, $idProveedor, $limite, $desplazamiento);
            $stmt->execute();
            $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            return array_map([self::class, 'normalizarResumen'], $filas);
        } finally {
            $stmt->close();
        }
    }

    public function contar(?string $estado = null, ?int $idProveedor = null): int
    {
        $sql = 'SELECT COUNT(*) AS cantidad FROM compra c ' . self::FILTROS;
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('ssii', $estado, $estado, $idProveedor, $idProveedor);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc();
            return (int) $fila['cantidad'];
        } finally {
            $stmt->close();
        }
    }

    public function buscarPorId(int $idCompra): ?array
    {
        $sql = self::RESUMEN . ' WHERE c.Id_compra = ?';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idCompra);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc();
            return $fila === null ? null : self::normalizarResumen($fila);
        } finally {
            $stmt->close();
        }
    }

    // Solo dentro de una transaccion iniciada por el servicio.
    // Lectura actual por PK, sin bloquear tablas ajenas mediante JOIN.
    public function bloquearPorId(int $idCompra): ?array
    {
        $sql = 'SELECT Id_compra AS id_compra, Id_proveedor AS id_proveedor,
                       Id_empleado AS id_empleado, Fecha AS fecha, Estado AS estado
                FROM compra WHERE Id_compra = ? FOR UPDATE';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idCompra);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc();
            if ($fila === null) {
                return null;
            }
            foreach (['id_compra', 'id_proveedor', 'id_empleado'] as $campo) {
                $fila[$campo] = (int) $fila[$campo];
            }
            return $fila;
        } finally {
            $stmt->close();
        }
    }

    // El empleado debe provenir de la identidad autenticada, no del JSON.
    // El servicio valida y crea cabecera + detalles en una misma transaccion.
    public function crear(int $idProveedor, int $idEmpleado, string $fecha): int
    {
        $sql = "INSERT INTO compra (Id_proveedor, Id_empleado, Fecha, Estado)
                VALUES (?, ?, ?, 'PENDIENTE')";
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('iis', $idProveedor, $idEmpleado, $fecha);
            $stmt->execute();
            return (int) $stmt->insert_id;
        } finally {
            $stmt->close();
        }
    }

    // Precondicion: el servicio ya bloqueo la orden y valido que es pendiente.
    // Devuelve filas modificadas; 0 puede significar que los datos eran iguales.
    public function actualizarCabecera(int $idCompra, int $idProveedor, string $fecha): int
    {
        $sql = "UPDATE compra SET Id_proveedor = ?, Fecha = ?
                WHERE Id_compra = ? AND BINARY Estado = 'PENDIENTE'";
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('isi', $idProveedor, $fecha, $idCompra);
            $stmt->execute();
            return $stmt->affected_rows;
        } finally {
            $stmt->close();
        }
    }

    // El servicio verifica detalles, relaciones comerciales y estado con locks.
    public function confirmar(int $idCompra): bool
    {
        $sql = "UPDATE compra SET Estado = 'CONFIRMADA'
                WHERE Id_compra = ? AND BINARY Estado = 'PENDIENTE'";
        return $this->ejecutarTransicion($sql, $idCompra);
    }

    // El servicio verifica ausencia de recepciones con la cabecera bloqueada.
    // El trigger de MariaDB vuelve a comprobar la condicion.
    public function cancelar(int $idCompra): bool
    {
        $sql = "UPDATE compra SET Estado = 'CANCELADA'
                WHERE Id_compra = ? AND BINARY Estado IN ('PENDIENTE', 'CONFIRMADA')";
        return $this->ejecutarTransicion($sql, $idCompra);
    }

    private function ejecutarTransicion(string $sql, int $idCompra): bool
    {
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idCompra);
            $stmt->execute();
            return $stmt->affected_rows === 1;
        } finally {
            $stmt->close();
        }
    }

    // Lectura actual; llamar dentro de la transaccion con cabecera bloqueada.
    // Cualquier recepcion impide cancelar, incluso si todas las unidades se rechazaron.
    public function existeRecepcion(int $idCompra): bool
    {
        $sql = 'SELECT Id_recepcion FROM recepcion_compra
                WHERE Id_compra = ? ORDER BY Id_recepcion LIMIT 1 FOR UPDATE';
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param('i', $idCompra);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc() !== null;
        } finally {
            $stmt->close();
        }
    }
}

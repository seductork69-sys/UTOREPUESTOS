<?php

declare(strict_types=1);

require_once __DIR__ . '/../Validators/RecepcionValidator.php';
require_once __DIR__ . '/IntentoOperacion.php';
require_once __DIR__ . '/../Models/Compra.php';

final class CierreRecepcionException extends RuntimeException {}

final class ExpedienteRecepcion
{
    private const PROYECCION = "SELECT e.Id_expediente AS id_expediente, e.Id_compra AS id_compra,
        e.Id_empleado AS id_empleado, e.Creado AS creado,
        CASE WHEN r.Id_recepcion IS NOT NULL AND x.Id_expediente IS NOT NULL THEN 'informacion_insuficiente'
             WHEN x.Id_expediente IS NOT NULL THEN 'cerrada_sin_ejecucion'
             WHEN r.Id_recepcion IS NULL THEN 'indeterminada'
             WHEN r.Id_compra=e.Id_compra AND r.Id_empleado=e.Id_empleado AND
                  BINARY r.Hash_solicitud = BINARY e.Huella THEN 'confirmada'
             ELSE 'informacion_insuficiente' END AS estado,
        CASE WHEN x.Id_expediente IS NULL AND r.Id_compra=e.Id_compra AND r.Id_empleado=e.Id_empleado AND
                  BINARY r.Hash_solicitud = BINARY e.Huella THEN r.Id_recepcion ELSE NULL END AS id_recepcion,
        x.Id_revisor AS id_revisor_cierre, x.Cerrado AS cerrado
        FROM polish_expediente_recepcion e LEFT JOIN recepcion_compra r ON r.Clave_idempotencia=e.Clave
        LEFT JOIN polish_cierre_recepcion x ON x.Id_expediente=e.Id_expediente";

    public function __construct(private mysqli $conexion) {}

    public function preparar(array $entrada, int $actor): array
    {
        $datos = RecepcionValidator::validarCreacion($entrada, $actor);
        $alta = $this->conexion->prepare(
            'INSERT INTO polish_expediente_recepcion (Clave, Id_compra, Id_empleado, Huella)
             SELECT ?, c.Id_compra, e.Id_usuario, ?
             FROM compra c JOIN empleado e ON e.Id_usuario = ?
             JOIN usuario u ON u.Id_usuario=e.Id_usuario
             WHERE c.Id_compra=? AND u.Estado = "Activo" AND e.Rol IN ("Administrador","Almacenista")'
        );
        try {
            $alta->execute([$datos['clave_idempotencia'], $datos['hash_solicitud'], $actor, $datos['id_compra']]);
            if ($alta->affected_rows !== 1) {
                throw new OutOfBoundsException('No se pudo preparar la recepción solicitada');
            }
            return ['id_expediente' => (string) $alta->insert_id];
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                throw $error;
            }
        } finally {
            $alta->close();
        }

        $buscar = $this->conexion->prepare(
            'SELECT e.Id_expediente, e.Id_compra, e.Id_empleado, e.Huella, x.Id_expediente AS Cierre
             FROM polish_expediente_recepcion e LEFT JOIN polish_cierre_recepcion x USING (Id_expediente) WHERE e.Clave = ?'
        );
        try {
            $buscar->execute([$datos['clave_idempotencia']]);
            $fila = $buscar->get_result()->fetch_assoc();
        } finally {
            $buscar->close();
        }
        if ($fila === null || (int) $fila['Id_compra'] !== $datos['id_compra'] ||
            (int) $fila['Id_empleado'] !== $actor || !hash_equals($fila['Huella'], $datos['hash_solicitud'])) {
            throw new IntentoConflicto('El expediente corresponde a otra intención');
        }
        return ['id_expediente' => (string) $fila['Id_expediente']]
            + ($fila['Cierre'] === null ? [] : ['estado' => 'cerrada_sin_ejecucion']);
    }

    /** La API exige una sesión de Administrador para esta proyección. */
    public function listar(int $compra): array
    {
        $stmt = $this->conexion->prepare(self::PROYECCION . ' WHERE e.Id_compra=? ORDER BY e.Id_expediente DESC LIMIT 100');
        try {
            $stmt->execute([$compra]);
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally {
            $stmt->close();
        }
    }

    /** Resuelve únicamente expedientes persistidos y serializa con RecepcionService::registrar. */
    public function cerrar(int $expediente, int $actor, mixed $motivo, mixed $evidencia): array
    {
        $motivo = self::textoRevision($motivo, 'un motivo');
        $evidencia = self::textoRevision($evidencia, 'una referencia o descripción de la evidencia');
        $ubicacion = $this->fila('SELECT Id_compra FROM polish_expediente_recepcion WHERE Id_expediente=?', $expediente);
        if ($ubicacion === null) {
            throw new OutOfBoundsException('Expediente no encontrado');
        }
        $orden = (int) $ubicacion['Id_compra'];
        $this->conexion->begin_transaction();
        try {
            if ((new Compra($this->conexion))->bloquearPorId($orden) === null) {
                throw new OutOfBoundsException('Orden no encontrada');
            }
            $admin = $this->fila('SELECT a.Id_usuario FROM empleado a JOIN usuario u ON u.Id_usuario=a.Id_usuario
                WHERE a.Id_usuario=? AND a.Rol="Administrador" AND u.Estado="Activo" FOR UPDATE', $actor);
            if ($admin === null) {
                throw new CierreRecepcionException('Permiso requerido', 403);
            }
            $intencion = $this->fila('SELECT Id_compra, Id_empleado, Clave, Huella
                FROM polish_expediente_recepcion WHERE Id_expediente=? FOR UPDATE', $expediente);
            if ($intencion === null || (int) $intencion['Id_compra'] !== $orden) {
                throw new IntentoConflicto('La identidad del expediente no se pudo verificar');
            }

            // Primera lectura consistente dentro de la transacción, posterior al bloqueo de orden.
            $estado = $this->fila(self::PROYECCION . ' WHERE e.Id_expediente=?', $expediente);
            if ($estado === null || $estado['estado'] === 'informacion_insuficiente' ||
                (int) $intencion['Id_empleado'] <= 0 ||
                !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $intencion['Clave']) ||
                !preg_match('/^[0-9a-f]{64}$/D', $intencion['Huella'])) {
                throw new IntentoConflicto('La evidencia persistida no permite cerrar el expediente');
            }
            $resultado = ['id_expediente' => (string) $expediente, 'estado' => $estado['estado'],
                'id_recepcion' => $estado['id_recepcion'], 'cierre_nuevo' => false];
            if ($estado['estado'] === 'indeterminada') {
                $stmt = $this->conexion->prepare('INSERT INTO polish_cierre_recepcion
                    (Id_expediente, Id_revisor, Motivo, Evidencia) VALUES (?,?,?,?)');
                try {
                    $stmt->execute([$expediente, $actor, $motivo, $evidencia]);
                } finally {
                    $stmt->close();
                }
                $resultado['estado'] = 'cerrada_sin_ejecucion';
                $resultado['cierre_nuevo'] = true;
            }
            $this->conexion->commit();
            return $resultado;
        } catch (Throwable $error) {
            $this->conexion->rollback();
            throw $error;
        }
    }

    private function fila(string $sql, int $id): ?array
    {
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->execute([$id]);
            return $stmt->get_result()->fetch_assoc();
        } finally {
            $stmt->close();
        }
    }

    private static function textoRevision(mixed $valor, string $campo): string
    {
        if (!is_string($valor) || !mb_check_encoding($valor, 'UTF-8') ||
            trim($valor) === '' || mb_strlen(trim($valor), 'UTF-8') > 255 ||
            preg_match('/[\p{Cc}\p{Cf}]/u', $valor)) {
            throw new InvalidArgumentException('Indica ' . $campo . ' de hasta 255 caracteres válidos');
        }
        return trim($valor);
    }


    public function revisar(int $expediente, int $actor, mixed $motivo): array
    {
        $motivo = self::textoRevision($motivo, 'un motivo');
        $stmt = $this->conexion->prepare(
            'INSERT INTO polish_revision_recepcion (Id_expediente, Id_revisor, Estado_observado, Motivo)
             SELECT p.id_expediente, a.Id_usuario, p.estado, ? FROM (' . self::PROYECCION . ') p
             JOIN empleado a ON a.Id_usuario=? AND a.Rol="Administrador"
             JOIN usuario u ON u.Id_usuario=a.Id_usuario AND u.Estado="Activo"
             WHERE p.id_expediente=?'
        );
        try {
            $stmt->execute([trim($motivo), $actor, $expediente]);
            if ($stmt->affected_rows !== 1) {
                throw new OutOfBoundsException('Expediente no disponible para revisión');
            }
            return ['id_revision' => (string) $stmt->insert_id];
        } finally {
            $stmt->close();
        }
    }
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Compra.php';
require_once __DIR__ . '/../Models/DetalleCompra.php';
require_once __DIR__ . '/../Models/RecepcionCompra.php';
require_once __DIR__ . '/../Models/DetalleRecepcion.php';
require_once __DIR__ . '/../Validators/RecepcionValidator.php';
require_once __DIR__ . '/../Validators/FechaInventarioValidator.php';

final class RecepcionServiceException extends RuntimeException {}
// Solo se genera al recibir 1062 del INSERT de cabecera, nunca de otros INSERT.
final class RecepcionClaveDuplicada extends RuntimeException {}

/** Dueno de la transaccion de recepcion. No escribe lotes ni controles. */
final class RecepcionService
{
    private Compra $compras;
    private DetalleCompra $detallesCompra;
    private RecepcionCompra $recepciones;
    private DetalleRecepcion $detallesRecepcion;

    public function __construct(private mysqli $conexion)
    {
        $this->compras = new Compra($conexion);
        $this->detallesCompra = new DetalleCompra($conexion);
        $this->recepciones = new RecepcionCompra($conexion);
        $this->detallesRecepcion = new DetalleRecepcion($conexion);
    }

    private function verificarConexionLibre(): void
    {
        $modo = (new mysqli_driver())->report_mode;
        $requerido = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;
        if (($modo & $requerido) !== $requerido) {
            throw new RuntimeException('La conexion requiere mysqli estricto');
        }
        $resultado = $this->conexion->query(
            'SELECT @@session.in_transaction AS en_transaccion,
                    @@session.autocommit AS autocommit,
                    @@session.tx_isolation AS aislamiento'
        );
        try {
            $fila = $resultado->fetch_assoc();
        } finally {
            $resultado->free();
        }
        if ($fila === null || (string) $fila['en_transaccion'] !== '0' ||
            !in_array((string) $fila['autocommit'], ['1', 'ON'], true) ||
            $fila['aislamiento'] !== 'REPEATABLE-READ') {
            throw new RuntimeException('Conexion no disponible para transaccion propia');
        }
    }

    private function descartarConexion(): void
    {
        try {
            $this->conexion->close();
        } catch (Throwable $error) {
            error_log('RecepcionService: no se pudo cerrar la conexion');
        }
    }

    private function transaccion(callable $operacion, bool $soloLectura = false): array
    {
        // No tomar posesion de una transaccion que pertenezca a otro servicio.
        $this->verificarConexionLibre();
        $iniciada = false;
        $confirmando = false;
        try {
            $flags = $soloLectura
                ? MYSQLI_TRANS_START_READ_ONLY | MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT
                : MYSQLI_TRANS_START_READ_WRITE;
            if (!$this->conexion->begin_transaction($flags)) {
                throw new RuntimeException('No se pudo iniciar la transaccion');
            }
            $iniciada = true;
            $resultado = $operacion();
            if (!is_array($resultado)) {
                throw new LogicException('Resultado interno invalido');
            }
            $confirmando = true;
            if (!$this->conexion->commit()) {
                throw new RuntimeException('No se pudo confirmar la transaccion');
            }
            return $resultado;
        } catch (Throwable $error) {
            if ($iniciada) {
                try {
                    if (!$this->conexion->rollback()) {
                        throw new RuntimeException('Rollback fallido');
                    }
                } catch (Throwable $falloRollback) {
                    error_log('RecepcionService: fallo de rollback');
                    $this->descartarConexion();
                    throw new RuntimeException('No se pudo revertir la operacion', 0, $error);
                }
            }
            if (!$iniciada || $confirmando) {
                // El resultado de un COMMIT fallido puede ser incierto.
                $this->descartarConexion();
                throw new RuntimeException('Fallo de infraestructura transaccional', 0, $error);
            }
            if ($error instanceof mysqli_sql_exception &&
                in_array($error->getCode(), [1205, 1213], true)) {
                throw new RecepcionServiceException('Conflicto de concurrencia; reintente con la misma clave si registra una recepcion', 409, $error);
            }
            throw $error;
        }
    }

    // Solo SQL fijo interno y parametros enteros previamente validados.
    private function consultarFila(string $sql, int ...$ids): ?array
    {
        $stmt = $this->conexion->prepare($sql);
        try {
            $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
            $stmt->execute();
            $resultado = $stmt->get_result();
            try {
                return $resultado->fetch_assoc();
            } finally {
                $resultado->free();
            }
        } finally {
            $stmt->close();
        }
    }

    private function verificarEmpleado(int $idEmpleado, bool $escritura): void
    {
        $sql = 'SELECT u.Estado AS estado, e.Rol AS rol
                FROM empleado e INNER JOIN usuario u ON u.Id_usuario = e.Id_usuario
                WHERE e.Id_usuario = ?';
        if ($escritura) {
            $sql .= ' FOR UPDATE';
        }
        $fila = $this->consultarFila($sql, $idEmpleado);
        if ($fila === null || strtolower(trim($fila['estado'])) !== 'activo') {
            throw new RecepcionServiceException('Empleado no autorizado', 403);
        }
        $roles = ['administrador', 'almacenista'];
        if (!in_array(strtolower(trim($fila['rol'])), $roles, true)) {
            throw new RecepcionServiceException('Empleado no autorizado', 403);
        }
    }

    // Mismo orden de bloqueo que CompraService: cabecera, luego identidad.
    private function bloquearAutorizada(int $idCompra, int $idEmpleado): array
    {
        $compra = $this->compras->bloquearPorId($idCompra);
        $this->verificarEmpleado($idEmpleado, true);
        if ($compra === null) {
            throw new RecepcionServiceException('Orden no encontrada', 404);
        }
        return $compra;
    }

    private function resultado(int $idRecepcion, int $idCompra, string $estado, bool $reutilizada): array
    {
        if ($idRecepcion <= 0) {
            throw new UnexpectedValueException('Identificador de recepcion inconsistente');
        }
        return ['id_recepcion' => $idRecepcion, 'id_compra' => $idCompra,
            'estado' => $estado, 'reutilizada' => $reutilizada];
    }

    // Primera lectura no bloqueante despues de los locks de orden y actor.
    // La cabecera persistida es inmutable; no se bloquea una clave ausente.
    private function recuperar(array $datos, int $idEmpleado, array $compra): ?array
    {
        $fila = $this->recepciones->buscarPorClave($datos['clave_idempotencia']);
        if ($fila === null) {
            return null;
        }
        if ($fila['id_compra'] !== $datos['id_compra'] ||
            $fila['id_empleado'] !== $idEmpleado ||
            !hash_equals($fila['hash_solicitud'], $datos['hash_solicitud'])) {
            throw new RecepcionServiceException('Clave de idempotencia reutilizada con otro contenido', 409);
        }
        return $this->resultado($fila['id_recepcion'], $datos['id_compra'], $compra['estado'], true);
    }

    // El mapa contiene todos los detalles bloqueados, no solo los recibidos.
    private function estadoCalculado(array $detalles, array $controles): string
    {
        if ($detalles === []) {
            throw new UnexpectedValueException('Orden sin detalles');
        }
        $aceptados = false;
        $pendientes = false;
        foreach ($detalles as $id => $detalle) {
            $cantidad = $controles[$id] ?? null;
            if ($detalle['cantidad_solicitada'] <= 0 || $cantidad === null ||
                $cantidad < 0 || $cantidad > $detalle['cantidad_solicitada']) {
                throw new UnexpectedValueException('Control auxiliar inconsistente');
            }
            $aceptados = $aceptados || $cantidad > 0;
            $pendientes = $pendientes || $cantidad < $detalle['cantidad_solicitada'];
        }
        return !$pendientes ? 'RECIBIDA' : ($aceptados ? 'PARCIAL' : 'CONFIRMADA');
    }

    private function controlesActuales(array $detalles): array
    {
        $controles = [];
        foreach ($detalles as $id => $detalle) {
            $controles[$id] = $this->detallesCompra->bloquearControl($id);
        }
        return $controles;
    }

    private function comprobarLote(int $idDetalleRecepcion, array $linea, array $detalle,
        ?int $idInventario, string $fecha): void
    {
        $lote = $this->detallesRecepcion->buscarLotePorDetalle($idDetalleRecepcion);
        if ($linea['cantidad_aceptada'] === 0) {
            if ($lote !== null) {
                throw new UnexpectedValueException('Rechazo total con lote');
            }
            return;
        }
        if ($lote === null || $lote['id_lote'] <= 0 || $idInventario === null ||
            $lote['id_inventario'] !== $idInventario ||
            $lote['id_detalle_recepcion'] !== $idDetalleRecepcion ||
            $lote['fecha_recepcion'] !== $fecha ||
            $lote['cantidad_inicial'] !== $linea['cantidad_aceptada'] ||
            $lote['costo_unitario'] !== $detalle['precio_unitario'] ||
            $lote['origen'] !== 'COMPRA') {
            throw new UnexpectedValueException('Lote generado inconsistente');
        }
    }

    /** La orden y el actor ya están bloqueados por registrar(). */
    private function exigirExpediente(array $datos, int $idEmpleado): void
    {
        $stmt = $this->conexion->prepare(
            'SELECT e.Id_compra, e.Id_empleado, e.Huella, x.Id_expediente AS Cierre
             FROM polish_expediente_recepcion e LEFT JOIN polish_cierre_recepcion x USING (Id_expediente)
             WHERE e.Clave = ? FOR UPDATE'
        );
        try {
            $stmt->execute([$datos['clave_idempotencia']]);
            $expediente = $stmt->get_result()->fetch_assoc();
        } finally {
            $stmt->close();
        }

        if ($expediente === null || (int) $expediente['Id_compra'] !== $datos['id_compra'] ||
            (int) $expediente['Id_empleado'] !== $idEmpleado ||
            !hash_equals($expediente['Huella'], $datos['hash_solicitud'])) {
            throw new RecepcionServiceException('No existe un expediente consistente para este intento', 409);
        }
        if ($expediente['Cierre'] !== null) {
            throw new RecepcionServiceException('Intención de recepción cerrada sin ejecución', 409);
        }
    }

    public function registrar(array $datos, int $idEmpleado): array
    {
        $idEmpleado = CompraValidator::validarId($idEmpleado);
        $datos = RecepcionValidator::validarCreacion($datos, $idEmpleado);
        try {
            return $this->transaccion(function () use ($datos, $idEmpleado): array {
                $idCompra = $datos['id_compra'];
                $compra = $this->bloquearAutorizada($idCompra, $idEmpleado);
                // Un replay valido se resuelve incluso si la orden ya es RECIBIDA.
                $replay = $this->recuperar($datos, $idEmpleado, $compra);
                if ($replay !== null) {
                    return $replay;
                }
                FechaInventarioValidator::exigirNoFutura($datos['fecha']);
                $this->exigirExpediente($datos, $idEmpleado);
                if (!in_array($compra['estado'], ['CONFIRMADA', 'PARCIAL'], true)) {
                    throw new RecepcionServiceException('La orden no admite nuevas recepciones', 409);
                }
                $detalles = [];
                foreach ($this->detallesCompra->bloquearPorCompra($idCompra) as $detalle) {
                    $detalles[$detalle['id_detalle_compra']] = $detalle;
                }
                ksort($detalles, SORT_NUMERIC);
                foreach ($datos['detalles'] as $linea) {
                    if (!isset($detalles[$linea['id_detalle_compra']])) {
                        throw new RecepcionServiceException('Detalle no encontrado en la orden', 404);
                    }
                }
                $controles = $this->controlesActuales($detalles);
                if ($this->estadoCalculado($detalles, $controles) !== $compra['estado']) {
                    throw new UnexpectedValueException('Estado inicial de orden inconsistente');
                }
                $esperados = $controles;
                $inventarios = [];
                foreach ($datos['detalles'] as $linea) {
                    $id = $linea['id_detalle_compra'];
                    $detalle = $detalles[$id];
                    $pendiente = $detalle['cantidad_solicitada'] - $controles[$id];
                    if ($linea['cantidad_recibida'] > $pendiente) {
                        throw new RecepcionServiceException('La recepcion supera las unidades pendientes', 409);
                    }
                    $esperados[$id] += $linea['cantidad_aceptada'];
                    if ($linea['cantidad_aceptada'] > 0) {
                        $inventarios[$detalle['id_producto']] = null;
                    }
                }
                // RN-COMP-049: no exigir ni modificar estado comercial.
                // Bloquear inventarios en orden estable antes de insertar.
                ksort($inventarios, SORT_NUMERIC);
                foreach ($inventarios as $idProducto => $ignorado) {
                    $idInventario = $this->detallesRecepcion->bloquearInventarioPorProducto($idProducto);
                    if ($idInventario === null) {
                        throw new RecepcionServiceException('El producto no tiene inventario configurado', 409);
                    }
                    if ($idInventario <= 0) {
                        throw new UnexpectedValueException('Inventario inconsistente');
                    }
                    $inventarios[$idProducto] = $idInventario;
                }
                try {
                    $idRecepcion = $this->recepciones->crear($idCompra, $idEmpleado,
                        $datos['fecha'], $datos['observacion'], $datos['clave_idempotencia'],
                        $datos['hash_solicitud']);
                } catch (mysqli_sql_exception $error) {
                    if ($error->getCode() === 1062) {
                        throw new RecepcionClaveDuplicada('Conflicto en insercion de cabecera', 0, $error);
                    }
                    throw $error;
                }
                if ($idRecepcion <= 0) {
                    throw new UnexpectedValueException('No se obtuvo ID de recepcion');
                }
                foreach ($datos['detalles'] as $linea) {
                    $id = $linea['id_detalle_compra'];
                    $idDetalle = $this->detallesRecepcion->crear($idRecepcion, $id,
                        $linea['cantidad_recibida'], $linea['cantidad_aceptada'], $linea['cantidad_rechazada']);
                    if ($idDetalle <= 0) {
                        throw new UnexpectedValueException('No se obtuvo ID de detalle');
                    }
                    $detalle = $detalles[$id];
                    $this->comprobarLote($idDetalle, $linea, $detalle,
                        $inventarios[$detalle['id_producto']] ?? null, $datos['fecha']);
                }
                $actuales = $this->controlesActuales($detalles);
                if ($actuales !== $esperados) {
                    throw new UnexpectedValueException('Acumulados generados inconsistentes');
                }
                $nuevoEstado = $this->estadoCalculado($detalles, $actuales);
                if ($nuevoEstado !== $compra['estado'] &&
                    !$this->recepciones->actualizarEstadoCompra($idCompra, $compra['estado'], $nuevoEstado)) {
                    throw new UnexpectedValueException('Transicion de estado inconsistente');
                }
                return $this->resultado($idRecepcion, $idCompra, $nuevoEstado, false);
            });
        } catch (RecepcionClaveDuplicada $error) {
            // Solo se llega aqui tras rollback exitoso de la transaccion propia.
            // Nuevo snapshot: la clave ganadora puede pertenecer a otra orden.
            // No repetir escrituras ni convertir un 1062 arbitrario en conflicto.
            return $this->transaccion(function () use ($datos, $idEmpleado, $error): array {
                $compra = $this->bloquearAutorizada($datos['id_compra'], $idEmpleado);
                $replay = $this->recuperar($datos, $idEmpleado, $compra);
                if ($replay === null) {
                    throw new RuntimeException('Conflicto de cabecera sin clave persistida', 0, $error);
                }
                return $replay;
            });
        }
    }

    public function consultar(array $datos, int $idEmpleado): array
    {
        $consulta = RecepcionValidator::validarConsulta($datos);
        if (!array_key_exists('id_recepcion', $consulta)) {
            throw new InvalidArgumentException('Se requiere el ID de la recepcion');
        }
        $idEmpleado = CompraValidator::validarId($idEmpleado);
        return $this->transaccion(function () use ($consulta, $idEmpleado): array {
            $this->verificarEmpleado($idEmpleado, false);
            $id = $consulta['id_recepcion'];
            $recepcion = $this->recepciones->buscarPorId($id);
            if ($recepcion === null) {
                throw new RecepcionServiceException('Recepcion no encontrada', 404);
            }
            $detalles = $this->detallesRecepcion->listarPorRecepcion($id);
            if ($detalles === [] || count($detalles) !== $recepcion['total_detalles']) {
                throw new UnexpectedValueException('Detalles de recepcion inconsistentes');
            }
            return ['recepcion' => $recepcion, 'detalles' => $detalles];
        }, true);
    }

    public function listar(array $datos, int $idEmpleado): array
    {
        $filtros = RecepcionValidator::validarConsulta($datos);
        if (array_key_exists('id_recepcion', $filtros)) {
            throw new InvalidArgumentException('La consulta individual no es un listado');
        }
        $idEmpleado = CompraValidator::validarId($idEmpleado);
        return $this->transaccion(function () use ($filtros, $idEmpleado): array {
            $this->verificarEmpleado($idEmpleado, false);
            $idCompra = $filtros['id_compra'];
            if ($this->compras->buscarPorId($idCompra) === null) {
                throw new RecepcionServiceException('Orden no encontrada', 404);
            }
            $total = $this->recepciones->contarPorCompra($idCompra);
            $limite = $filtros['limite'];
            $recepciones = $this->recepciones->listarPorCompra($idCompra, $limite, $filtros['desplazamiento']);
            return ['recepciones' => $recepciones, 'paginacion' => [
                'pagina' => $filtros['pagina'], 'por_pagina' => $limite,
                'total_registros' => $total,
                'total_paginas' => intdiv($total, $limite) + ($total % $limite !== 0 ? 1 : 0)]];
        }, true);
    }
}

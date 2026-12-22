<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Compra.php';
require_once __DIR__ . '/../Models/DetalleCompra.php';
require_once __DIR__ . '/../Validators/CompraValidator.php';

// Solo mensajes controlados de negocio; el controlador decide la respuesta HTTP.
require_once __DIR__ . "/IntentoOperacion.php";

final class CompraServiceException extends RuntimeException
{
}

class CompraService
{
    private mysqli $conexion;
    private Compra $compras;
    private DetalleCompra $detalles;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
        $this->compras = new Compra($conexion);
        $this->detalles = new DetalleCompra($conexion);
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
            error_log('CompraService: no se pudo cerrar la conexion');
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
                    error_log('CompraService: fallo de rollback');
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
                throw new CompraServiceException('Conflicto de concurrencia; consulte la orden nuevamente', 409, $error);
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
            throw new CompraServiceException('Empleado no autorizado', 403);
        }
        $roles = $escritura ? ['administrador'] : ['administrador', 'almacenista'];
        if (!in_array(strtolower(trim($fila['rol'])), $roles, true)) {
            throw new CompraServiceException('Empleado no autorizado', 403);
        }
    }

    private function bloquearCabecera(int $idCompra): array
    {
        $fila = $this->compras->bloquearPorId($idCompra);
        if ($fila === null) {
            throw new CompraServiceException('Orden no encontrada', 404);
        }
        return $fila;
    }

    private function exigirPendiente(array $compra): void
    {
        if ($compra['estado'] !== 'PENDIENTE') {
            throw new CompraServiceException('La orden no esta pendiente', 409);
        }
    }

    // Orden de bloqueo: productos ascendentes, proveedor, asociaciones ascendentes.
    private function bloquearRelaciones(int $idProveedor, array $idsProductos): void
    {
        $idsProductos = array_values(array_unique($idsProductos));
        sort($idsProductos, SORT_NUMERIC);
        foreach ($idsProductos as $idProducto) {
            $fila = $this->consultarFila(
                'SELECT Estado AS estado FROM producto WHERE Id_producto = ? FOR UPDATE',
                $idProducto
            );
            if ($fila === null || $fila['estado'] !== 'Activo') {
                throw new CompraServiceException('Producto no disponible', 409);
            }
        }
        $fila = $this->consultarFila(
            'SELECT Estado AS estado FROM proveedor WHERE Id_proveedor = ? FOR UPDATE',
            $idProveedor
        );
        if ($fila === null || $fila['estado'] !== 'Activo') {
            throw new CompraServiceException('Proveedor no disponible', 409);
        }
        foreach ($idsProductos as $idProducto) {
            $fila = $this->consultarFila(
                'SELECT Estado AS estado FROM producto_proveedor
                 WHERE Id_producto = ? AND Id_proveedor = ? FOR UPDATE',
                $idProducto, $idProveedor
            );
            if ($fila === null || $fila['estado'] !== 'Activo') {
                throw new CompraServiceException('Asociacion comercial no disponible', 409);
            }
        }
    }

    private function exigirControlCero(int $idDetalle): void
    {
        $aceptada = $this->detalles->bloquearControl($idDetalle);
        if ($aceptada === null || $aceptada !== 0) {
            throw new UnexpectedValueException('Control auxiliar inconsistente en orden pendiente');
        }
    }

    // El empleado proviene de la sesion, nunca del cuerpo de la solicitud.
    public function crear(array $datos, int $idEmpleado): array
    {
        $clave = IntentoOperacion::clave($datos["clave_idempotencia"] ?? null);
        unset($datos["clave_idempotencia"]);
        $datos = CompraValidator::validarCreacion($datos);
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($datos, $idEmpleado, $clave): array {
            $this->verificarEmpleado($idEmpleado, true);
            $canonica = $datos;
            usort($canonica['detalles'], static fn (array $a, array $b): int => $a['id_producto'] <=> $b['id_producto']);
            return IntentoOperacion::ejecutar(
                $this->conexion, 'orden', $idEmpleado, $clave, $canonica,
                function () use ($datos, $idEmpleado): array {
                    $idsProductos = array_column($datos['detalles'], 'id_producto');
                    $this->bloquearRelaciones($datos['id_proveedor'], $idsProductos);

                    $idCompra = $this->compras->crear(
                        $datos['id_proveedor'], $idEmpleado, $datos['fecha']
                    );
                    if ($idCompra <= 0) {
                        throw new UnexpectedValueException('No se obtuvo el ID de la orden');
                    }

                    foreach ($datos['detalles'] as $detalle) {
                        $idDetalle = $this->detalles->crear(
                            $idCompra,
                            $detalle['id_producto'],
                            $detalle['cantidad_solicitada'],
                            $detalle['precio_unitario'],
                            $detalle['subtotal']
                        );
                        if ($idDetalle <= 0) {
                            throw new UnexpectedValueException('No se obtuvo el ID del detalle');
                        }
                        $this->exigirControlCero($idDetalle);
                    }

                    return ['id_compra' => $idCompra, 'estado' => 'PENDIENTE'];
                }
            );
        });
    }

    public function actualizarCabecera(array $datos, int $idEmpleado): array
    {
        $datos = CompraValidator::validarCabecera($datos);
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($datos, $idEmpleado): array {
            // Bloquear primero la cabecera; verificar permisos antes de revelar su existencia.
            $compra = $this->compras->bloquearPorId($datos['id_compra']);
            $this->verificarEmpleado($idEmpleado, true);
            if ($compra === null) {
                throw new CompraServiceException('Orden no encontrada', 404);
            }
            $this->exigirPendiente($compra);

            $cambiaProveedor = $compra['id_proveedor'] !== $datos['id_proveedor'];
            $cambiaFecha = $compra['fecha'] !== $datos['fecha'];

            if ($cambiaProveedor) {
                $detalles = $this->detalles->bloquearPorCompra($datos['id_compra']);
                $idsProductos = array_column($detalles, 'id_producto');
                $this->bloquearRelaciones($datos['id_proveedor'], $idsProductos);
                foreach ($detalles as $detalle) {
                    $this->exigirControlCero($detalle['id_detalle_compra']);
                }
            }

            // Cambiar solo la fecha no exige reactivar relaciones comerciales.
            // Una solicitud identica tampoco necesita ejecutar un UPDATE.
            $modificada = $cambiaProveedor || $cambiaFecha;
            if ($modificada) {
                $afectadas = $this->compras->actualizarCabecera(
                    $datos['id_compra'], $datos['id_proveedor'], $datos['fecha']
                );
                if ($afectadas !== 1) {
                    throw new UnexpectedValueException('Actualizacion de cabecera inconsistente');
                }
            }

            return [
                'id_compra' => $datos['id_compra'],
                'estado' => 'PENDIENTE',
                'modificada' => $modificada
            ];
        });
    }
    // Cabecera primero; no revelar su existencia a empleados no autorizados.
    private function bloquearPendienteAutorizada(int $idCompra, int $idEmpleado): array
    {
        $compra = $this->compras->bloquearPorId($idCompra);
        $this->verificarEmpleado($idEmpleado, true);
        if ($compra === null) {
            throw new CompraServiceException('Orden no encontrada', 404);
        }
        $this->exigirPendiente($compra);
        return $compra;
    }

    private function localizarDetalle(array $detalles, int $idDetalle): array
    {
        foreach ($detalles as $detalle) {
            if ($detalle['id_detalle_compra'] === $idDetalle) {
                return $detalle;
            }
        }
        throw new CompraServiceException('Detalle no encontrado en la orden', 404);
    }

    public function agregarDetalle(array $datos, int $idEmpleado): array
    {
        $datos = CompraValidator::validarAltaDetalle($datos);
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($datos, $idEmpleado): array {
            $idCompra = $datos['id_compra'];
            $compra = $this->bloquearPendienteAutorizada($idCompra, $idEmpleado);
            $detalles = $this->detalles->bloquearPorCompra($idCompra);
            foreach ($detalles as $detalle) {
                if ($detalle['id_producto'] === $datos['id_producto']) {
                    throw new CompraServiceException('Producto repetido en la orden', 409);
                }
            }
            $this->bloquearRelaciones($compra['id_proveedor'], [$datos['id_producto']]);

            $idDetalle = $this->detalles->crear(
                $idCompra,
                $datos['id_producto'],
                $datos['cantidad_solicitada'],
                $datos['precio_unitario'],
                $datos['subtotal']
            );
            if ($idDetalle <= 0) {
                throw new UnexpectedValueException('No se obtuvo el ID del detalle');
            }
            $this->exigirControlCero($idDetalle);

            return ['id_compra' => $idCompra, 'id_detalle_compra' => $idDetalle];
        });
    }

    public function actualizarDetalle(array $datos, int $idEmpleado): array
    {
        $datos = CompraValidator::validarEdicionDetalle($datos);
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($datos, $idEmpleado): array {
            $idCompra = $datos['id_compra'];
            $idDetalle = $datos['id_detalle_compra'];
            $compra = $this->bloquearPendienteAutorizada($idCompra, $idEmpleado);
            $detalles = $this->detalles->bloquearPorCompra($idCompra);
            $detalle = $this->localizarDetalle($detalles, $idDetalle);

            // El producto se obtiene del detalle persistido, no de la solicitud.
            $this->bloquearRelaciones($compra['id_proveedor'], [$detalle['id_producto']]);
            $this->exigirControlCero($idDetalle);

            $modificado = $detalle['cantidad_solicitada'] !== $datos['cantidad_solicitada'] ||
                $detalle['precio_unitario'] !== $datos['precio_unitario'] ||
                $detalle['subtotal'] !== $datos['subtotal'];
            if ($modificado) {
                $afectadas = $this->detalles->actualizar(
                    $idCompra,
                    $idDetalle,
                    $datos['cantidad_solicitada'],
                    $datos['precio_unitario'],
                    $datos['subtotal']
                );
                if ($afectadas !== 1) {
                    throw new UnexpectedValueException('Actualizacion de detalle inconsistente');
                }
            }

            return [
                'id_compra' => $idCompra,
                'id_detalle_compra' => $idDetalle,
                'modificado' => $modificado
            ];
        });
    }

    public function eliminarDetalle(array $datos, int $idEmpleado): array
    {
        $datos = CompraValidator::validarBajaDetalle($datos);
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($datos, $idEmpleado): array {
            $idCompra = $datos['id_compra'];
            $idDetalle = $datos['id_detalle_compra'];
            $this->bloquearPendienteAutorizada($idCompra, $idEmpleado);
            $detalles = $this->detalles->bloquearPorCompra($idCompra);
            $this->localizarDetalle($detalles, $idDetalle);
            $this->exigirControlCero($idDetalle);

            // Eliminar permite sanear borradores con relaciones inactivas.
            if (!$this->detalles->eliminar($idCompra, $idDetalle)) {
                throw new UnexpectedValueException('Eliminacion de detalle inconsistente');
            }
            if ($this->detalles->bloquearControl($idDetalle) !== null) {
                throw new UnexpectedValueException('El control auxiliar no fue eliminado');
            }

            return [
                'id_compra' => $idCompra,
                'id_detalle_compra' => $idDetalle,
                'eliminado' => true
            ];
        });
    }

    public function confirmar(array $datos, int $idEmpleado): array
    {
        $datos = CompraValidator::validarAccion($datos);
        if ($datos['accion'] !== 'confirmar') {
            throw new InvalidArgumentException('Accion incorrecta para confirmar');
        }
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($datos, $idEmpleado): array {
            $idCompra = $datos['id_compra'];
            $compra = $this->bloquearPendienteAutorizada($idCompra, $idEmpleado);
            $detalles = $this->detalles->bloquearPorCompra($idCompra);
            if ($detalles === []) {
                throw new CompraServiceException('No se puede confirmar una orden sin detalles', 409);
            }

            $this->bloquearRelaciones(
                $compra['id_proveedor'], array_column($detalles, 'id_producto')
            );
            foreach ($detalles as $detalle) {
                $this->exigirControlCero($detalle['id_detalle_compra']);
            }

            if (!$this->compras->confirmar($idCompra)) {
                throw new UnexpectedValueException('Confirmacion de orden inconsistente');
            }
            return ['id_compra' => $idCompra, 'estado' => 'CONFIRMADA'];
        });
    }

    public function cancelar(array $datos, int $idEmpleado): array
    {
        $datos = CompraValidator::validarAccion($datos);
        if ($datos['accion'] !== 'cancelar') {
            throw new InvalidArgumentException('Accion incorrecta para cancelar');
        }
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($datos, $idEmpleado): array {
            $idCompra = $datos['id_compra'];
            // Igual que en las demas escrituras: cabecera antes de verificar empleado.
            $compra = $this->compras->bloquearPorId($idCompra);
            $this->verificarEmpleado($idEmpleado, true);
            if ($compra === null) {
                throw new CompraServiceException('Orden no encontrada', 404);
            }
            if (!in_array($compra['estado'], ['PENDIENTE', 'CONFIRMADA'], true)) {
                throw new CompraServiceException('La orden no se puede cancelar en su estado actual', 409);
            }

            // Lectura actual: cualquier recepcion impide cancelar, incluso si fue rechazada.
            if ($this->compras->existeRecepcion($idCompra)) {
                throw new CompraServiceException('No se puede cancelar una orden con recepciones', 409);
            }
            // No reactivar ni exigir relaciones comerciales activas para cancelar.
            if (!$this->compras->cancelar($idCompra)) {
                throw new UnexpectedValueException('Cancelacion de orden inconsistente');
            }
            return ['id_compra' => $idCompra, 'estado' => 'CANCELADA'];
        });
    }

    public function listar(array $datos, int $idEmpleado): array
    {
        $filtros = CompraValidator::validarConsulta($datos);
        if (array_key_exists('id_compra', $filtros)) {
            throw new InvalidArgumentException('La consulta individual no es un listado');
        }
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($filtros, $idEmpleado): array {
            $this->verificarEmpleado($idEmpleado, false);
            $total = $this->compras->contar(
                $filtros['estado'], $filtros['id_proveedor']
            );
            $compras = $this->compras->listar(
                $filtros['estado'],
                $filtros['id_proveedor'],
                $filtros['limite'],
                $filtros['desplazamiento']
            );
            $limite = $filtros['limite'];
            $paginas = intdiv($total, $limite) + ($total % $limite !== 0 ? 1 : 0);

            return [
                'compras' => $compras,
                'paginacion' => [
                    'pagina' => $filtros['pagina'],
                    'por_pagina' => $limite,
                    'total_registros' => $total,
                    'total_paginas' => $paginas
                ]
            ];
        }, true);
    }

    public function consultar(array $datos, int $idEmpleado): array
    {
        $consulta = CompraValidator::validarConsulta($datos);
        if (!array_key_exists('id_compra', $consulta)) {
            throw new InvalidArgumentException('Se requiere el ID de la orden');
        }
        $idEmpleado = CompraValidator::validarId($idEmpleado);

        return $this->transaccion(function () use ($consulta, $idEmpleado): array {
            // Verificar permisos antes de revelar la existencia de una orden.
            $this->verificarEmpleado($idEmpleado, false);
            $idCompra = $consulta['id_compra'];
            $compra = $this->compras->buscarPorId($idCompra);
            if ($compra === null) {
                throw new CompraServiceException('Orden no encontrada', 404);
            }
            $detalles = $this->detalles->listarPorCompra($idCompra);
            if (count($detalles) !== $compra['total_detalles']) {
                throw new UnexpectedValueException('Detalle de orden inconsistente');
            }

            return ['compra' => $compra, 'detalles' => $detalles];
        }, true);
    }
}

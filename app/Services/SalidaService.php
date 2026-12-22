<?php

require_once __DIR__ . "/../Models/Lote.php";
require_once __DIR__ . "/../Models/MovimientoInventario.php";
require_once __DIR__ . "/../Validators/SalidaValidator.php";

require_once __DIR__ . "/IntentoOperacion.php";

class SalidaService
{
    private mysqli $conexion;

    private Lote $modeloLote;

    private MovimientoInventario $modeloMovimiento;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;

        $this->modeloLote = new Lote($conexion);

        $this->modeloMovimiento =
            new MovimientoInventario($conexion);
    }

    public function registrar(
        array $datos,
        int $idEmpleado
    ): array
    {
        // Validar los datos.

        $clave = IntentoOperacion::clave($datos["clave_idempotencia"] ?? null);
        $datos = SalidaValidator::validar($datos);

        if ($idEmpleado <= 0) {

            throw new InvalidArgumentException(
                "Empleado invalido"
            );
        }

        // Utilizar lecturas actualizadas durante la operacion.

        $this->conexion->query(
            "SET TRANSACTION ISOLATION LEVEL READ COMMITTED"
        );

        // Iniciar la transaccion.

        $this->conexion->begin_transaction();

        try {

            // Verificar empleado y permisos.

            $this->verificarEmpleado($idEmpleado);
            $resultado = IntentoOperacion::ejecutar(
                $this->conexion, 'salida', $idEmpleado, $clave, $datos,
                function () use ($datos, $idEmpleado): array {

                    // Bloquear inventario y verificar estado.

                    $this->verificarInventario(
                        $datos["id_inventario"]
                    );

                    // Bloquear los lotes.

                    $this->modeloLote->bloquearPorInventario(
                        $datos["id_inventario"]
                    );

                    // Consultar existencias en orden FIFO.

                    $lotes = $this->modeloLote->listarDisponibles(
                        $datos["id_inventario"]
                    );

                    $stockDisponible = 0;

                    foreach ($lotes as $lote) {

                        $stockDisponible +=
                            (int) $lote["stock_actual"];
                    }

                    // Verificar disponibilidad total.

                    if ($datos["cantidad"] > $stockDisponible) {

                        throw new DomainException(
                            "Stock insuficiente"
                        );
                    }

                    // Distribuir la salida entre los lotes.

                    $pendiente = $datos["cantidad"];

                    $movimientos = [];

                    foreach ($lotes as $lote) {

                        if ($pendiente === 0) {
                            break;
                        }

                        $stockLote =
                            (int) $lote["stock_actual"];

                        $cantidadSalida = min(
                            $pendiente,
                            $stockLote
                        );

                        // Registrar movimiento.

                        $idMovimiento =
                            $this->modeloMovimiento->registrarSalida(
                                (int) $lote["id_lote"],
                                $idEmpleado,
                                $cantidadSalida,
                                $datos["motivo"]
                            );

                        $movimientos[] = [
                            "id_movimiento" => $idMovimiento,
                            "id_lote" => (int) $lote["id_lote"],
                            "cantidad" => $cantidadSalida
                        ];

                        $pendiente -= $cantidadSalida;
                    }

                    // Comprobar que se desconto toda la cantidad.

                    if ($pendiente !== 0) {

                        throw new RuntimeException(
                            "No se completo la salida"
                        );
                    }

                    $stockFinal =
                        $stockDisponible - $datos["cantidad"];

                    // Confirmar todos los movimientos.

                    return [
                        "mensaje" => "Salida registrada correctamente",
                        "id_inventario" => $datos["id_inventario"],
                        "cantidad" => $datos["cantidad"],
                        "stock_anterior" => $stockDisponible,
                        "stock_actual" => $stockFinal,
                        "movimientos" => $movimientos
                    ];
                }
            );
            $this->conexion->commit();
            return $resultado;

        } catch (Throwable $error) {

            $this->conexion->rollback();

            throw $error;
        }
    }

    private function verificarEmpleado(int $id): void
    {
        $sql = "SELECT
                    u.Estado AS estado,
                    e.Rol AS rol
                FROM empleado AS e
                INNER JOIN usuario AS u
                    ON e.Id_usuario = u.Id_usuario
                WHERE e.Id_usuario = ?
                FOR UPDATE";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $id);

            $consulta->execute();

            $empleado = $consulta
                ->get_result()
                ->fetch_assoc();

        } finally {

            $consulta->close();
        }

        if (!$empleado) {

            throw new OutOfBoundsException(
                "El empleado no existe"
            );
        }

        if (
            strtolower(trim($empleado["estado"]))
                !== "activo"
        ) {

            throw new DomainException(
                "El empleado esta inactivo"
            );
        }

        $rol = strtolower(trim($empleado["rol"]));

        if (
            !in_array(
                $rol,
                ["administrador", "almacenista"],
                true
            )
        ) {

            throw new DomainException(
                "El empleado no tiene permiso para registrar salidas"
            );
        }
    }

    private function verificarInventario(int $id): void
    {
        $sql = "SELECT
                    i.Id_inventario,
                    p.Estado AS estado
                FROM inventario AS i
                INNER JOIN producto AS p
                    ON i.Id_producto = p.Id_producto
                WHERE i.Id_inventario = ?
                FOR UPDATE";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $id);

            $consulta->execute();

            $inventario = $consulta
                ->get_result()
                ->fetch_assoc();

        } finally {

            $consulta->close();
        }

        if (!$inventario) {

            throw new OutOfBoundsException(
                "El inventario no existe"
            );
        }

        if (
            strtolower(trim($inventario["estado"]))
                !== "activo"
        ) {

            throw new DomainException(
                "No se pueden registrar salidas de productos inactivos"
            );
        }
    }
}

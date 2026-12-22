<?php

require_once __DIR__ . "/../Models/Lote.php";
require_once __DIR__ . "/../Models/EntradaManual.php";
require_once __DIR__ . "/../Validators/EntradaValidator.php";

require_once __DIR__ . "/IntentoOperacion.php";

class EntradaService
{
    private mysqli $conexion;

    private Lote $modeloLote;

    private EntradaManual $modeloEntrada;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;

        $this->modeloLote = new Lote($conexion);

        $this->modeloEntrada = new EntradaManual($conexion);
    }

    public function registrar(
        array $datos,
        int $idEmpleado
    ): array
    {
        // Validar los datos recibidos.
        $clave = IntentoOperacion::clave($datos["clave_idempotencia"] ?? null);
        $datos = EntradaValidator::validar($datos);

        if ($idEmpleado <= 0) {

            throw new InvalidArgumentException(
                "Empleado invalido"
            );
        }

        // Iniciar la transaccion.
        $this->conexion->begin_transaction();

        try {

            // Comprobar las reglas de negocio.
            $this->verificarEmpleado($idEmpleado);
            $partes = explode('.', $datos['costo_unitario'], 2);
            $datos['costo_unitario'] = (ltrim($partes[0], '0') ?: '0') .
                '.' . str_pad($partes[1] ?? '', 2, '0');
            $resultado = IntentoOperacion::ejecutar(
                $this->conexion, 'entrada', $idEmpleado, $clave, $datos,
                function () use ($datos, $idEmpleado): array {

                    $this->verificarInventario(
                        $datos["id_inventario"]
                    );

                    // Registrar el lote de mercancia.
                    $idLote = $this->modeloLote->crear($datos);

                    // Registrar el responsable de la entrada.
                    $idEntrada = $this->modeloEntrada->crear(
                        $idLote,
                        $idEmpleado,
                        $datos["motivo"]
                    );

                    // Confirmar ambas operaciones.
                    return [
                        "mensaje" => "Entrada registrada correctamente",
                        "id_entrada" => $idEntrada,
                        "id_lote" => $idLote,
                        "id_inventario" => $datos["id_inventario"],
                        "cantidad" => $datos["cantidad"]
                    ];
                }
            );
            $this->conexion->commit();
            return $resultado;

        } catch (Throwable $error) {

            // Revertir los cambios si ocurre un error.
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
            strtolower(trim($empleado["estado"])) !== "activo"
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
                "El empleado no tiene permiso para registrar entradas"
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
            strtolower(trim($inventario["estado"])) !== "activo"
        ) {

            throw new DomainException(
                "No se pueden registrar entradas de productos inactivos"
            );
        }
    }
}
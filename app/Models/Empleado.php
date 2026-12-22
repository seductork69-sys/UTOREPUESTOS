
<?php

require_once __DIR__ . "/../Validators/PasswordValidator.php";

class Empleado
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Consultar todos los empleados.

    public function listar(): array
    {
        $sql = "
            SELECT
                u.Id_usuario AS id,
                u.Nombre AS nombre,
                u.Documento AS documento,
                u.Telefono AS telefono,
                u.Correo AS correo,
                u.Estado AS estado,
                e.Rol AS rol
            FROM usuario u
            INNER JOIN empleado e
                ON u.Id_usuario = e.Id_usuario
            ORDER BY u.Nombre
        ";

        return $this->conexion
            ->query($sql)
            ->fetch_all(MYSQLI_ASSOC);
    }

    // Crear usuario y empleado en una transaccion.

    public function crear(
        array $datos,
        int $idResponsable
    ): int
    {
        $this->conexion->begin_transaction();

        try {

            $this->bloquearEmpleados($idResponsable);

            $hash = password_hash(
                $datos["clave"],
                PASSWORD_BCRYPT
            );

            $stmt = $this->conexion->prepare("
                INSERT INTO usuario (
                    Nombre,
                    Documento,
                    Telefono,
                    Correo,
                    Clave_hash,
                    Estado
                )
                VALUES (?, ?, ?, ?, ?, 'Activo')
            ");

            $stmt->bind_param(
                "sssss",
                $datos["nombre"],
                $datos["documento"],
                $datos["telefono"],
                $datos["correo"],
                $hash
            );

            $stmt->execute();

            $id = (int) $this->conexion->insert_id;

            $stmt->close();

            $stmt = $this->conexion->prepare("
                INSERT INTO empleado (
                    Id_usuario,
                    Rol
                )
                VALUES (?, ?)
            ");

            $stmt->bind_param(
                "is",
                $id,
                $datos["rol"]
            );

            $stmt->execute();
            $stmt->close();

            $this->conexion->commit();

            return $id;

        } catch (Throwable $error) {

            $this->conexion->rollback();

            throw $error;
        }
    }

    // Actualizar datos y rol del empleado.

    public function actualizar(
        int $id,
        array $datos,
        int $idResponsable
    ): void
    {
        $this->conexion->begin_transaction();

        try {

            $empleados = $this->bloquearEmpleados(
                $idResponsable
            );

            $actual = $this->buscarBloqueado(
                $empleados,
                $id
            );

            $this->protegerAdministrador(
                $empleados,
                $actual,
                $datos["rol"],
                $actual["estado"],
                $idResponsable
            );

            $stmt = $this->conexion->prepare("
                UPDATE usuario
                SET Nombre = ?,
                    Documento = ?,
                    Telefono = ?,
                    Correo = ?,
                    Version_sesion = Version_sesion + ?
                WHERE Id_usuario = ?
            ");

            $cambioRol = (int) ($actual["rol"] !== $datos["rol"]);
            $stmt->bind_param(
                "ssssii",
                $datos["nombre"],
                $datos["documento"],
                $datos["telefono"],
                $datos["correo"],
                $cambioRol,
                $id
            );

            $stmt->execute();
            $stmt->close();

            $stmt = $this->conexion->prepare("
                UPDATE empleado
                SET Rol = ?
                WHERE Id_usuario = ?
            ");

            $stmt->bind_param(
                "si",
                $datos["rol"],
                $id
            );

            $stmt->execute();
            $stmt->close();

            $this->conexion->commit();

        } catch (Throwable $error) {

            $this->conexion->rollback();

            throw $error;
        }
    }

    // Activar o desactivar un empleado.

    public function cambiarEstado(
        int $id,
        string $estado,
        int $idResponsable
    ): void
    {
        $this->conexion->begin_transaction();

        try {

            $empleados = $this->bloquearEmpleados(
                $idResponsable
            );

            $actual = $this->buscarBloqueado(
                $empleados,
                $id
            );

            $this->protegerAdministrador(
                $empleados,
                $actual,
                $actual["rol"],
                $estado,
                $idResponsable
            );

            $stmt = $this->conexion->prepare("
                UPDATE usuario
                SET Estado = ?,
                    Version_sesion = Version_sesion + ?
                WHERE Id_usuario = ?
            ");

            $cambioEstado = (int) ($actual["estado"] !== $estado);
            $stmt->bind_param("sii", $estado, $cambioEstado, $id);

            $stmt->execute();
            $stmt->close();

            $this->conexion->commit();

        } catch (Throwable $error) {

            $this->conexion->rollback();

            throw $error;
        }
    }

    // Restablecer contrasena.

    public function cambiarClave(
        int $id,
        string $clave,
        int $idResponsable
    ): void
    {
        $this->conexion->begin_transaction();

        try {

            $empleados = $this->bloquearEmpleados(
                $idResponsable
            );

            $actual = $this->buscarBloqueado($empleados, $id);
            PasswordValidator::validarContexto($clave, $actual);

            $hash = password_hash(
                $clave,
                PASSWORD_BCRYPT
            );

            $stmt = $this->conexion->prepare("
                UPDATE usuario
                SET Clave_hash = ?,
                    Version_sesion = Version_sesion + 1
                WHERE Id_usuario = ?
            ");

            $stmt->bind_param(
                "si",
                $hash,
                $id
            );

            $stmt->execute();
            $stmt->close();

            $this->conexion->commit();

        } catch (Throwable $error) {

            $this->conexion->rollback();

            throw $error;
        }
    }

    // Bloquear empleados durante operaciones administrativas.

    private function bloquearEmpleados(
        int $idResponsable
    ): array
    {
        $sql = "
            SELECT
                u.Id_usuario AS id,
                u.Estado AS estado,
                u.Nombre AS nombre,
                u.Documento AS documento,
                u.Correo AS correo,
                e.Rol AS rol
            FROM empleado e
            INNER JOIN usuario u
                ON u.Id_usuario = e.Id_usuario
            ORDER BY e.Id_usuario
            FOR UPDATE
        ";

        $empleados = $this->conexion
            ->query($sql)
            ->fetch_all(MYSQLI_ASSOC);

        foreach ($empleados as $empleado) {

            if (
                (int) $empleado["id"] === $idResponsable &&
                $empleado["rol"] === "Administrador" &&
                $empleado["estado"] === "Activo"
            ) {
                return $empleados;
            }
        }

        throw new DomainException(
            "El responsable ya no tiene permisos administrativos"
        );
    }

    // Localizar un empleado dentro de los registros bloqueados.

    private function buscarBloqueado(
        array $empleados,
        int $id
    ): array
    {
        foreach ($empleados as $empleado) {

            if ((int) $empleado["id"] === $id) {

                return $empleado;
            }
        }

        throw new OutOfBoundsException(
            "Empleado no encontrado"
        );
    }

    // Evitar que el sistema quede sin administradores.

    private function protegerAdministrador(
        array $empleados,
        array $actual,
        string $nuevoRol,
        string $nuevoEstado,
        int $idResponsable
    ): void
    {
        if (
            (int) $actual["id"] === $idResponsable &&
            (
                $nuevoRol !== "Administrador" ||
                $nuevoEstado !== "Activo"
            )
        ) {
            throw new DomainException(
                "No puede retirar sus propios permisos administrativos"
            );
        }

        if (
            $actual["rol"] === "Administrador" &&
            $actual["estado"] === "Activo" &&
            (
                $nuevoRol !== "Administrador" ||
                $nuevoEstado !== "Activo"
            )
        ) {

            $administradores = 0;

            foreach ($empleados as $empleado) {

                if (
                    $empleado["rol"] === "Administrador" &&
                    $empleado["estado"] === "Activo"
                ) {
                    $administradores++;
                }
            }

            if ($administradores <= 1) {

                throw new DomainException(
                    "Debe existir al menos un administrador activo"
                );
            }
        }
    }
}

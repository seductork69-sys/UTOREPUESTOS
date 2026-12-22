
<?php

class Usuario
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    public function buscarEmpleadoPorCorreo(
        string $correo
    ): ?array
    {
        $sql = "
            SELECT
                u.Id_usuario AS id,
                u.Nombre AS nombre,
                u.Correo AS correo,
                u.Clave_hash AS clave_hash,
                u.Version_sesion AS version_sesion,
                u.Estado AS estado,
                e.Rol AS rol
            FROM usuario u
            INNER JOIN empleado e
                ON u.Id_usuario = e.Id_usuario
            WHERE u.Correo = ?
            LIMIT 1
        ";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param("s", $correo);

        $stmt->execute();

        $resultado = $stmt->get_result();

        $usuario = $resultado->fetch_assoc();

        $stmt->close();

        return $usuario ?: null;
    }

    public function buscarEmpleadoPorId(
        int $id
    ): ?array
    {
        $sql = "
           SELECT
             u.Id_usuario AS id,
             u.Nombre AS nombre,
             u.Correo AS correo,
             u.Clave_hash AS clave_hash,
                u.Version_sesion AS version_sesion,
             u.Estado AS estado,
             e.Rol AS rol
            FROM usuario u
            INNER JOIN empleado e
                ON u.Id_usuario = e.Id_usuario
            WHERE u.Id_usuario = ?
            LIMIT 1
        ";

        $stmt = $this->conexion->prepare($sql);

        $stmt->bind_param("i", $id);

        $stmt->execute();

        $resultado = $stmt->get_result();

        $usuario = $resultado->fetch_assoc();

        $stmt->close();

        return $usuario ?: null;
    }
}

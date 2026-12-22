<?php

class Proveedor
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Consultar todos los proveedores.
    public function listar(): array
    {
        $sql = "SELECT
                    Id_proveedor AS id,
                    Nombre AS nombre,
                    Nit AS nit,
                    Telefono AS telefono,
                    Correo AS correo,
                    Estado AS estado
                FROM proveedor
                ORDER BY Nombre, Id_proveedor";

        $resultado = $this->conexion->query($sql);

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }

    // Consultar un proveedor por su identificador.
    public function buscarPorId(int $id): ?array
    {
        $sql = "SELECT
                    Id_proveedor AS id,
                    Nombre AS nombre,
                    Nit AS nit,
                    Telefono AS telefono,
                    Correo AS correo,
                    Estado AS estado
                FROM proveedor
                WHERE Id_proveedor = ?";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $id);

            $consulta->execute();

            $resultado = $consulta->get_result();

            return $resultado->fetch_assoc() ?: null;

        } finally {

            $consulta->close();
        }
    }

    // Verificar si existe un proveedor.
    public function existe(int $id): bool
    {
        return $this->buscarPorId($id) !== null;
    }

    public function existeNitEquivalente(string $nit, int $excepto = 0): bool
    {
        $consulta = $this->conexion->prepare("
            SELECT 1 FROM proveedor
            WHERE Id_proveedor <> ?
              AND REPLACE(REPLACE(Nit, '.', ''), ' ', '') = ?
            LIMIT 1
        ");

        try {
            $consulta->bind_param("is", $excepto, $nit);
            $consulta->execute();
            return $consulta->get_result()->num_rows > 0;
        } finally {
            $consulta->close();
        }
    }

    // Registrar un nuevo proveedor.
    public function crear(array $datos): int
    {
        $sql = "INSERT INTO proveedor
                (
                    Nombre,
                    Nit,
                    Telefono,
                    Correo,
                    Estado
                )
                VALUES (?, ?, ?, ?, 'Activo')";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "ssss",
                $datos["nombre"],
                $datos["nit"],
                $datos["telefono"],
                $datos["correo"]
            );

            $consulta->execute();

            return (int) $consulta->insert_id;

        } finally {

            $consulta->close();
        }
    }

    // Actualizar los datos de un proveedor.
    public function actualizar(
        int $id,
        array $datos
    ): void
    {
        $sql = "UPDATE proveedor
                SET Nombre = ?,
                    Nit = ?,
                    Telefono = ?,
                    Correo = ?
                WHERE Id_proveedor = ?";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "ssssi",
                $datos["nombre"],
                $datos["nit"],
                $datos["telefono"],
                $datos["correo"],
                $id
            );

            $consulta->execute();

        } finally {

            $consulta->close();
        }
    }

    // Desactivar o reactivar un proveedor.
    public function cambiarEstado(
        int $id,
        string $estado
    ): void
    {
        if (!in_array(
            $estado,
            ["Activo", "Inactivo"],
            true
        )) {
            throw new InvalidArgumentException(
                "Estado de proveedor no permitido"
            );
        }

        $sql = "UPDATE proveedor
                SET Estado = ?
                WHERE Id_proveedor = ?";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "si",
                $estado,
                $id
            );

            $consulta->execute();

        } finally {

            $consulta->close();
        }
    }
}

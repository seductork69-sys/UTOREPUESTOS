<?php

class Producto
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Consultar todos los productos.
    public function listar(): array
    {
        $sql = "SELECT
                    Id_producto AS id,
                    Codigo AS codigo,
                    Nombre AS nombre,
                    Marca AS marca,
                    Referencia AS referencia,
                    Precio_venta AS precio,
                    Estado AS estado
                FROM producto
                ORDER BY Id_producto";

        $resultado = $this->conexion->query($sql);

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }

    // Registrar un nuevo producto.
    public function crear(array $datos): int
    {
        $sql = "INSERT INTO producto
                (
                    Codigo,
                    Nombre,
                    Marca,
                    Referencia,
                    Precio_venta,
                    Estado
                )
                VALUES (?, ?, ?, ?, ?, ?)";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "ssssss",
                $datos["codigo"],
                $datos["nombre"],
                $datos["marca"],
                $datos["referencia"],
                $datos["precio"],
                $datos["estado"]
            );

            $consulta->execute();

            return (int) $consulta->insert_id;

        } finally {

            $consulta->close();
        }
    }
        // Verificar si existe un producto.
    public function existe(int $id): bool
    {
        $sql = "SELECT Id_producto
                FROM producto
                WHERE Id_producto = ?";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $id);

            $consulta->execute();

            $consulta->store_result();

            return $consulta->num_rows > 0;

        } finally {

            $consulta->close();
        }
    }

    // Actualizar un producto existente.

public function actualizar(
    int $id,
    array $datos,
    bool $puedeCambiarEstado = true
): void
{
    $sql = "UPDATE producto
            SET Codigo = ?,
                Nombre = ?,
                Marca = ?,
                Referencia = ?,
                Precio_venta = ?,
                Estado = IF(?, ?, Estado)
            WHERE Id_producto = ?";

    $consulta = $this->conexion->prepare($sql);

    $permisoEstado = $puedeCambiarEstado ? 1 : 0;

    try {

        $consulta->bind_param(
            "sssssisi",
            $datos["codigo"],
            $datos["nombre"],
            $datos["marca"],
            $datos["referencia"],
            $datos["precio"],
            $permisoEstado,
            $datos["estado"],
            $id
        );

        $consulta->execute();

    } finally {

        $consulta->close();
    }
}

        // Cambiar el estado de un producto.
    public function cambiarEstado(
        int $id,
        string $estado
    ): void
    {
        $sql = "UPDATE producto
                SET Estado = ?
                WHERE Id_producto = ?";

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
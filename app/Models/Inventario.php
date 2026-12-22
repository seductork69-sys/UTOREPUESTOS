<?php

class Inventario
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Consultar productos y sus existencias.
    public function listar(): array
    {
        $sql = "SELECT
                    p.Id_producto AS id,
                    p.Id_producto AS id_producto,
                    p.Codigo AS codigo,
                    p.Nombre AS nombre,
                    p.Marca AS marca,
                    p.Referencia AS referencia,
                    p.Precio_venta AS precio,
                    p.Estado AS estado,
                    v.Id_inventario AS id_inventario,
                    v.Stock_minimo AS stock_minimo,
                    v.Ubicacion AS ubicacion,
                    v.Stock_actual AS stock_actual
                FROM producto AS p
                LEFT JOIN vista_stock_producto AS v
                    ON p.Id_producto = v.Id_producto
                ORDER BY p.Id_producto";

        $resultado = $this->conexion->query($sql);

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }
        // Verificar si existe el producto.
    public function existeProducto(int $id): bool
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

    // Crear la configuracion de inventario.
    public function crear(array $datos): int
    {
        $sql = "INSERT INTO inventario
                    (Id_producto, Stock_minimo, Ubicacion)
                VALUES (?, ?, ?)";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "iis",
                $datos["id_producto"],
                $datos["stock_minimo"],
                $datos["ubicacion"]
            );

            $consulta->execute();

            return (int) $this->conexion->insert_id;

        } finally {

            $consulta->close();
        }
    }

    // Actualizar la configuracion.
    public function actualizar(array $datos): void
    {
        $sql = "UPDATE inventario
                SET Stock_minimo = ?,
                    Ubicacion = ?
                WHERE Id_producto = ?";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "isi",
                $datos["stock_minimo"],
                $datos["ubicacion"],
                $datos["id_producto"]
            );

            $consulta->execute();

        } finally {

            $consulta->close();
        }
    }

    // Verificar si el inventario esta configurado.
    public function existeInventario(int $id): bool
    {
        $sql = "SELECT Id_inventario
                FROM inventario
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
}
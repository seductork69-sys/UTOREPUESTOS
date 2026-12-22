<?php

declare(strict_types=1);

class ProductoProveedor
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // ========================================
    // CONSULTA BASE
    // ========================================

    private const CONSULTA_BASE = "
        SELECT
            pp.Id_producto AS id_producto,
            pp.Id_proveedor AS id_proveedor,
            p.Codigo AS codigo_producto,
            p.Nombre AS nombre_producto,
            p.Estado AS estado_producto,
            pr.Nombre AS nombre_proveedor,
            pr.Nit AS nit_proveedor,
            pr.Estado AS estado_proveedor,
            pp.Precio_referencia AS precio_referencia,
            pp.Tiempo_entrega_dias AS tiempo_entrega_dias,
            pp.Estado AS estado
        FROM producto_proveedor pp
        INNER JOIN producto p
            ON p.Id_producto = pp.Id_producto
        INNER JOIN proveedor pr
            ON pr.Id_proveedor = pp.Id_proveedor
    ";

    // ========================================
    // LISTAR ASOCIACIONES
    // ========================================

    public function listar(): array
    {
        $sql = self::CONSULTA_BASE . "
            ORDER BY pr.Nombre, p.Nombre
        ";

        $resultado = $this->conexion->query($sql);

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }

    // ========================================
    // CONSULTAR ASOCIACION ESPECIFICA
    // ========================================

    public function buscar(
        int $idProducto,
        int $idProveedor
    ): ?array {

        $sql = self::CONSULTA_BASE . "
            WHERE pp.Id_producto = ?
            AND pp.Id_proveedor = ?
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param(
                "ii",
                $idProducto,
                $idProveedor
            );

            $stmt->execute();

            $resultado = $stmt->get_result();

            return $resultado->fetch_assoc() ?: null;

        } finally {

            $stmt->close();
        }
    }

    // ========================================
    // LISTAR PRODUCTOS DE UN PROVEEDOR
    // ========================================

    public function listarPorProveedor(
        int $idProveedor
    ): array {

        $sql = self::CONSULTA_BASE . "
            WHERE pp.Id_proveedor = ?
            ORDER BY p.Nombre
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param("i", $idProveedor);

            $stmt->execute();

            return $stmt->get_result()
                ->fetch_all(MYSQLI_ASSOC);

        } finally {

            $stmt->close();
        }
    }

    // ========================================
    // LISTAR PROVEEDORES DE UN PRODUCTO
    // ========================================

    public function listarPorProducto(
        int $idProducto
    ): array {

        $sql = self::CONSULTA_BASE . "
            WHERE pp.Id_producto = ?
            ORDER BY pr.Nombre
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param("i", $idProducto);

            $stmt->execute();

            return $stmt->get_result()
                ->fetch_all(MYSQLI_ASSOC);

        } finally {

            $stmt->close();
        }
    }

    // ========================================
    // CREAR ASOCIACION
    // ========================================

    public function crear(
        int $idProducto,
        int $idProveedor,
        ?string $precioReferencia,
        ?int $tiempoEntrega
    ): void {

        $sql = "
            INSERT INTO producto_proveedor (
                Id_producto,
                Id_proveedor,
                Precio_referencia,
                Tiempo_entrega_dias
            )
            VALUES (?, ?, ?, ?)
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param(
                "iisi",
                $idProducto,
                $idProveedor,
                $precioReferencia,
                $tiempoEntrega
            );

            $stmt->execute();

        } finally {

            $stmt->close();
        }
    }

    // ========================================
    // ACTUALIZAR CONDICIONES COMERCIALES
    // ========================================

    public function actualizar(
        int $idProducto,
        int $idProveedor,
        ?string $precioReferencia,
        ?int $tiempoEntrega
    ): void {

        $sql = "
            UPDATE producto_proveedor
            SET
                Precio_referencia = ?,
                Tiempo_entrega_dias = ?
            WHERE Id_producto = ?
            AND Id_proveedor = ?
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param(
                "siii",
                $precioReferencia,
                $tiempoEntrega,
                $idProducto,
                $idProveedor
            );

            $stmt->execute();

        } finally {

            $stmt->close();
        }
    }

    // ========================================
    // CAMBIAR ESTADO
    // ========================================

    public function cambiarEstado(
        int $idProducto,
        int $idProveedor,
        string $estado
    ): void {

        $sql = "
            UPDATE producto_proveedor
            SET Estado = ?
            WHERE Id_producto = ?
            AND Id_proveedor = ?
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param(
                "sii",
                $estado,
                $idProducto,
                $idProveedor
            );

            $stmt->execute();

        } finally {

            $stmt->close();
        }
    }

    // ========================================
    // BLOQUEAR PRODUCTO
    // ========================================

    public function bloquearProducto(
        int $idProducto
    ): ?array {

        $sql = "
            SELECT
                Id_producto AS id_producto,
                Estado AS estado
            FROM producto
            WHERE Id_producto = ?
            FOR UPDATE
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param("i", $idProducto);

            $stmt->execute();

            return $stmt->get_result()
                ->fetch_assoc() ?: null;

        } finally {

            $stmt->close();
        }
    }

    // ========================================
    // BLOQUEAR PROVEEDOR
    // ========================================

    public function bloquearProveedor(
        int $idProveedor
    ): ?array {

        $sql = "
            SELECT
                Id_proveedor AS id_proveedor,
                Estado AS estado
            FROM proveedor
            WHERE Id_proveedor = ?
            FOR UPDATE
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param("i", $idProveedor);

            $stmt->execute();

            return $stmt->get_result()
                ->fetch_assoc() ?: null;

        } finally {

            $stmt->close();
        }
    }

    // ========================================
    // BLOQUEAR ASOCIACION
    // ========================================

    public function bloquearAsociacion(
        int $idProducto,
        int $idProveedor
    ): ?array {

        $sql = "
            SELECT
                Id_producto AS id_producto,
                Id_proveedor AS id_proveedor,
                Precio_referencia AS precio_referencia,
                Tiempo_entrega_dias AS tiempo_entrega_dias,
                Estado AS estado
            FROM producto_proveedor
            WHERE Id_producto = ?
            AND Id_proveedor = ?
            FOR UPDATE
        ";

        $stmt = $this->conexion->prepare($sql);

        try {

            $stmt->bind_param(
                "ii",
                $idProducto,
                $idProveedor
            );

            $stmt->execute();

            return $stmt->get_result()
                ->fetch_assoc() ?: null;

        } finally {

            $stmt->close();
        }
    }

}
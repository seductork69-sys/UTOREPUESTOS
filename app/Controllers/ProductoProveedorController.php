<?php

declare(strict_types=1);

require_once __DIR__ . "/../Models/ProductoProveedor.php";

require_once __DIR__ . "/../Validators/ProductoProveedorValidator.php";

require_once __DIR__ . "/../Core/Response.php";

class ProductoProveedorController
{
    private mysqli $conexion;

    private ProductoProveedor $modelo;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;

        $this->modelo = new ProductoProveedor($conexion);
    }

    // ========================================
    // LISTAR Y CONSULTAR ASOCIACIONES
    // ========================================

    public function listar(array $filtros = []): void
    {
        $this->responder(function () use ($filtros) {

            $tieneProducto = array_key_exists(
                "id_producto",
                $filtros
            );

            $tieneProveedor = array_key_exists(
                "id_proveedor",
                $filtros
            );

            if ($tieneProducto && $tieneProveedor) {

                $ids = ProductoProveedorValidator::
                    validarIdentificadores($filtros);

                $asociacion = $this->modelo->buscar(
                    $ids["id_producto"],
                    $ids["id_proveedor"]
                );

                if ($asociacion === null) {

                    throw new OutOfBoundsException(
                        "Asociacion no encontrada"
                    );
                }

                return $asociacion;
            }

            if ($tieneProducto) {

                $id = ProductoProveedorValidator::validarId(
                    $filtros["id_producto"],
                    "ID del producto"
                );

                return $this->modelo->listarPorProducto($id);
            }

            if ($tieneProveedor) {

                $id = ProductoProveedorValidator::validarId(
                    $filtros["id_proveedor"],
                    "ID del proveedor"
                );

                return $this->modelo->listarPorProveedor($id);
            }

            return $this->modelo->listar();
        });
    }

    // ========================================
    // CREAR ASOCIACION
    // ========================================

    public function crear(array $entrada): void
    {
        $this->responder(function () use ($entrada) {

            $datos = ProductoProveedorValidator::
                validarDatos($entrada);

            $idProducto = $datos["id_producto"];

            $idProveedor = $datos["id_proveedor"];

            return $this->transaccion(function () use (
                $datos,
                $idProducto,
                $idProveedor
            ) {

                $padres = $this->bloquearPadres(
                    $idProducto,
                    $idProveedor
                );

                $existente = $this->modelo->bloquearAsociacion(
                    $idProducto,
                    $idProveedor
                );

                if ($existente !== null) {

                    throw new DomainException(
                        "La asociacion ya existe"
                    );
                }

                $this->verificarPadresActivos($padres);

                $this->modelo->crear(
                    $idProducto,
                    $idProveedor,
                    $datos["precio_referencia"],
                    $datos["tiempo_entrega_dias"]
                );

                return [
                    "mensaje" => "Asociacion registrada correctamente",

                    "asociacion" => $this->modelo->buscar(
                        $idProducto,
                        $idProveedor
                    )
                ];
            });

        }, 201);
    }

    // ========================================
    // ACTUALIZAR CONDICIONES COMERCIALES
    // ========================================

    public function actualizar(array $entrada): void
    {
        $this->responder(function () use ($entrada) {

            $datos = ProductoProveedorValidator::
                validarDatos($entrada);

            $idProducto = $datos["id_producto"];

            $idProveedor = $datos["id_proveedor"];

            return $this->transaccion(function () use (
                $datos,
                $idProducto,
                $idProveedor
            ) {

                $padres = $this->bloquearPadres(
                    $idProducto,
                    $idProveedor
                );

                $asociacion = $this->exigirAsociacion(
                    $idProducto,
                    $idProveedor
                );

                if ($asociacion["estado"] !== "Activo") {

                    throw new DomainException(
                        "Debe reactivar la asociacion antes de editarla"
                    );
                }

                $this->verificarPadresActivos($padres);

                $this->modelo->actualizar(
                    $idProducto,
                    $idProveedor,
                    $datos["precio_referencia"],
                    $datos["tiempo_entrega_dias"]
                );

                return [
                    "mensaje" => "Asociacion actualizada correctamente",

                    "asociacion" => $this->modelo->buscar(
                        $idProducto,
                        $idProveedor
                    )
                ];
            });
        });
    }

    // ========================================
    // DESACTIVAR
    // ========================================

    public function desactivar(array $entrada): void
    {
        $this->cambiarEstado($entrada, "Inactivo");
    }

    // ========================================
    // REACTIVAR
    // ========================================

    public function reactivar(array $entrada): void
    {
        $this->cambiarEstado($entrada, "Activo");
    }

    // ========================================
    // CAMBIO DE ESTADO
    // ========================================

    private function cambiarEstado(
        array $entrada,
        string $estado
    ): void {

        $this->responder(function () use ($entrada, $estado) {

            $ids = ProductoProveedorValidator::
                validarIdentificadores($entrada);

            $idProducto = $ids["id_producto"];

            $idProveedor = $ids["id_proveedor"];

            return $this->transaccion(function () use (
                $idProducto,
                $idProveedor,
                $estado
            ) {

                $padres = $this->bloquearPadres(
                    $idProducto,
                    $idProveedor
                );

                $asociacion = $this->exigirAsociacion(
                    $idProducto,
                    $idProveedor
                );

                if ($estado === "Activo") {

                    $this->verificarPadresActivos($padres);
                }

                if ($asociacion["estado"] === $estado) {

                    return [
                        "mensaje" => "La asociacion ya tiene ese estado",

                        "asociacion" => $this->modelo->buscar(
                            $idProducto,
                            $idProveedor
                        )
                    ];
                }

                $this->modelo->cambiarEstado(
                    $idProducto,
                    $idProveedor,
                    $estado
                );

                return [
                    "mensaje" => $estado === "Activo"
                        ? "Asociacion reactivada correctamente"
                        : "Asociacion desactivada correctamente",

                    "asociacion" => $this->modelo->buscar(
                        $idProducto,
                        $idProveedor
                    )
                ];
            });
        });
    }

    // ========================================
    // BLOQUEAR PRODUCTO Y PROVEEDOR
    // ========================================

    private function bloquearPadres(
        int $idProducto,
        int $idProveedor
    ): array {

        $producto = $this->modelo->bloquearProducto(
            $idProducto
        );

        if ($producto === null) {

            throw new OutOfBoundsException(
                "Producto no encontrado"
            );
        }

        $proveedor = $this->modelo->bloquearProveedor(
            $idProveedor
        );

        if ($proveedor === null) {

            throw new OutOfBoundsException(
                "Proveedor no encontrado"
            );
        }

        return [
            "producto" => $producto,
            "proveedor" => $proveedor
        ];
    }

    // ========================================
    // VERIFICAR ESTADOS
    // ========================================

    private function verificarPadresActivos(
        array $padres
    ): void {

        if ($padres["producto"]["estado"] !== "Activo") {

            throw new DomainException(
                "El producto se encuentra inactivo"
            );
        }

        if ($padres["proveedor"]["estado"] !== "Activo") {

            throw new DomainException(
                "El proveedor se encuentra inactivo"
            );
        }
    }

    // ========================================
    // EXIGIR ASOCIACION EXISTENTE
    // ========================================

    private function exigirAsociacion(
        int $idProducto,
        int $idProveedor
    ): array {

        $asociacion = $this->modelo->bloquearAsociacion(
            $idProducto,
            $idProveedor
        );

        if ($asociacion === null) {

            throw new OutOfBoundsException(
                "Asociacion no encontrada"
            );
        }

        return $asociacion;
    }

    // ========================================
    // CONTROL DE TRANSACCIONES
    // ========================================

    private function transaccion(
        callable $operacion
    ): array {

        $this->conexion->begin_transaction();

        try {

            $resultado = $operacion();

            $this->conexion->commit();

            return $resultado;

        } catch (Throwable $error) {

            $this->conexion->rollback();

            throw $error;
        }
    }

    // ========================================
    // RESPUESTAS HTTP ESTANDARIZADAS
    // ========================================

    private function responder(
        callable $operacion,
        int $codigo = 200
    ): void {

        try {

            $resultado = $operacion();

            Response::json($resultado, $codigo);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);

        } catch (OutOfBoundsException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 404);

        } catch (DomainException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 409);

        } catch (mysqli_sql_exception $error) {

            if ((int) $error->getCode() === 1062) {

                Response::json([
                    "mensaje" => "La asociacion ya existe"
                ], 409);

            } elseif (
                in_array(
                    (int) $error->getCode(),
                    [1205, 1213],
                    true
                )
            ) {

                Response::json([
                    "mensaje" => "Conflicto temporal. Intente nuevamente"
                ], 409);

            } else {

                error_log($error->getMessage());

                Response::json([
                    "mensaje" => "Error interno del servidor"
                ], 500);
            }

        } catch (Throwable $error) {

            error_log($error->getMessage());

            Response::json([
                "mensaje" => "Error interno del servidor"
            ], 500);
        }
    }
}
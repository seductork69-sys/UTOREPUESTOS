<?php

require_once __DIR__ . "/../Core/Response.php";
require_once __DIR__ . "/../Models/Producto.php";
require_once __DIR__ . "/../Validators/ProductoValidator.php";

class ProductoController
{
    private Producto $modelo;

    public function __construct(Producto $modelo)
    {
        $this->modelo = $modelo;
    }

    // Consultar productos.
    public function listar(): void
    {
        $productos = $this->modelo->listar();

        Response::json([
            "productos" => $productos
        ], 200);
    }

    // Registrar un producto.
    public function crear(array $entrada): void
    {
        try {

            // Validar los datos recibidos.
            $datos = ProductoValidator::validar(
                $entrada
            );

            // Registrar el producto.
            $id = $this->modelo->crear($datos);

            // Responder al cliente.
            Response::json([
                "mensaje" => "Producto registrado correctamente",
                "id" => $id
            ], 201);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);

        } catch (mysqli_sql_exception $error) {

            // Codigo duplicado.
            if ($error->getCode() === 1062) {

                Response::json([
                    "mensaje" => "El codigo del producto ya existe"
                ], 409);

                return;
            }

            // Delegar otros errores al punto de entrada.
            throw $error;
        }
    }
        // Actualizar un producto.
    public function actualizar(
            array $entrada,
            bool $puedeCambiarEstado = true
            ): void
    {
        try {

            // Validar el identificador.
            $id = ProductoValidator::validarId(
                $entrada["id"] ?? ""
            );

            // Validar los datos del producto.
            $datos = ProductoValidator::validar(
                $entrada
            );

            // Verificar que el producto exista.
            if (!$this->modelo->existe($id)) {

                Response::json([
                    "mensaje" => "El producto no existe"
                ], 404);

                return;
            }

            // Actualizar el producto.
            $this->modelo->actualizar(
                 $id,
                 $datos,
                 $puedeCambiarEstado
            );

            Response::json([
                "mensaje" => "Producto actualizado correctamente",
                "id" => $id
            ], 200);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);

        } catch (mysqli_sql_exception $error) {

            if ($error->getCode() === 1062) {

                Response::json([
                    "mensaje" => "El codigo del producto ya existe"
                ], 409);

                return;
            }

            throw $error;
        }
    }
        // Desactivar un producto.
    public function desactivar($entrada): void
    {
        $this->gestionarEstado(
            $entrada,
            "Inactivo"
        );
    }

    // Reactivar un producto.
    public function reactivar($entrada): void
    {
        $this->gestionarEstado(
            $entrada,
            "Activo"
        );
    }

    // Gestionar el cambio de estado.
    private function gestionarEstado(
        $entrada,
        string $estado
    ): void
    {
        try {

            $id = ProductoValidator::validarId(
                $entrada
            );

            if (!$this->modelo->existe($id)) {

                Response::json([
                    "mensaje" => "El producto no existe"
                ], 404);

                return;
            }

            $this->modelo->cambiarEstado(
                $id,
                $estado
            );

            $mensaje = $estado === "Activo"
                ? "Producto reactivado correctamente"
                : "Producto desactivado correctamente";

            Response::json([
                "mensaje" => $mensaje,
                "id" => $id,
                "estado" => $estado
            ], 200);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);
        }
    }
}
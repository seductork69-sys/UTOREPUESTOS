<?php

require_once __DIR__ . "/../Core/Response.php";
require_once __DIR__ . "/../Models/Inventario.php";
require_once __DIR__ . "/../Validators/InventarioValidator.php";

class InventarioController
{
    private Inventario $modelo;

    public function __construct(Inventario $modelo)
    {
        $this->modelo = $modelo;
    }

    // Consultar existencias.
    public function listar(): void
    {
        $productos = $this->modelo->listar();

        Response::json([
            "productos" => $productos
        ], 200);
    }

    // Configurar un inventario.
    public function crear(array $entrada): void
    {
        try {

            $datos = InventarioValidator::validar(
                $entrada
            );

            $id = $datos["id_producto"];

            if (!$this->modelo->existeProducto($id)) {

                Response::json([
                    "mensaje" => "El producto no existe"
                ], 404);

                return;
            }

            $idInventario = $this->modelo->crear(
                $datos
            );

            Response::json([
                "mensaje" => "Inventario configurado correctamente",
                "id_inventario" => $idInventario
            ], 201);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);

        } catch (mysqli_sql_exception $error) {

            if ($error->getCode() === 1062) {

                Response::json([
                    "mensaje" => "El producto ya tiene inventario"
                ], 409);

                return;
            }

            throw $error;
        }
    }

    // Modificar la configuracion.
    public function actualizar(array $entrada): void
    {
        try {

            $datos = InventarioValidator::validar(
                $entrada
            );

            $id = $datos["id_producto"];

            if (!$this->modelo->existeInventario($id)) {

                Response::json([
                    "mensaje" => "Inventario no encontrado"
                ], 404);

                return;
            }

            $this->modelo->actualizar($datos);

            Response::json([
                "mensaje" => "Inventario actualizado correctamente",
                "id_producto" => $id
            ], 200);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);
        }
    }
}
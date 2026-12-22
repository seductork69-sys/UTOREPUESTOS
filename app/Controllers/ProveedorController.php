<?php

require_once __DIR__ . "/../Core/Response.php";
require_once __DIR__ . "/../Models/Proveedor.php";
require_once __DIR__ . "/../Validators/ProveedorValidator.php";

class ProveedorController
{
    private Proveedor $modelo;

    public function __construct(Proveedor $modelo)
    {
        $this->modelo = $modelo;
    }

    // Consultar todos los proveedores.
    public function listar(): void
    {
        $proveedores = $this->modelo->listar();

        Response::json([
            "proveedores" => $proveedores
        ], 200);
    }

    // Consultar un proveedor por su ID.
    public function consultar($entrada): void
    {
        try {

            $id = ProveedorValidator::validarId(
                $entrada
            );

            $proveedor = $this->modelo->buscarPorId(
                $id
            );

            if ($proveedor === null) {

                Response::json([
                    "mensaje" => "El proveedor no existe"
                ], 404);

                return;
            }

            Response::json([
                "proveedor" => $proveedor
            ], 200);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);
        }
    }

    // Registrar un nuevo proveedor.
    public function crear(array $entrada): void
    {
        try {

            $datos = ProveedorValidator::validar(
                $entrada
            );

            if ($this->modelo->existeNitEquivalente($datos["nit"])) {
                Response::json(["mensaje" => "El NIT del proveedor ya existe"], 409);
                return;
            }

            $id = $this->modelo->crear($datos);

            Response::json([
                "mensaje" => "Proveedor registrado correctamente",
                "id" => $id
            ], 201);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);

        } catch (mysqli_sql_exception $error) {

            if ($error->getCode() === 1062) {

                Response::json([
                    "mensaje" => "El NIT del proveedor ya existe"
                ], 409);

                return;
            }

            throw $error;
        }
    }

    // Actualizar los datos de un proveedor.
    public function actualizar(array $entrada): void
    {
        try {

            $id = ProveedorValidator::validarId(
                $entrada["id"] ?? ""
            );

            $actual = $this->modelo->buscarPorId($id);
            if ($actual === null) {

                Response::json([
                    "mensaje" => "El proveedor no existe"
                ], 404);

                return;
            }

            $datos = ProveedorValidator::validar($entrada, $actual["nit"]);
            if ($datos["nit"] !== $actual["nit"] && $this->modelo->existeNitEquivalente($datos["nit"], $id)) {
                Response::json(["mensaje" => "El NIT del proveedor ya existe"], 409);
                return;
            }

            $this->modelo->actualizar(
                $id,
                $datos
            );

            Response::json([
                "mensaje" => "Proveedor actualizado correctamente",
                "id" => $id
            ], 200);

        } catch (InvalidArgumentException $error) {

            Response::json([
                "mensaje" => $error->getMessage()
            ], 400);

        } catch (mysqli_sql_exception $error) {

            if ($error->getCode() === 1062) {

                Response::json([
                    "mensaje" => "El NIT del proveedor ya existe"
                ], 409);

                return;
            }

            throw $error;
        }
    }

    // Desactivar un proveedor.
    public function desactivar($entrada): void
    {
        $this->gestionarEstado(
            $entrada,
            "Inactivo"
        );
    }

    // Reactivar un proveedor.
    public function reactivar($entrada): void
    {
        $this->gestionarEstado(
            $entrada,
            "Activo"
        );
    }

    // Gestionar los cambios de estado.
    private function gestionarEstado(
        $entrada,
        string $estado
    ): void
    {
        try {

            $id = ProveedorValidator::validarId(
                $entrada
            );

            $estado = ProveedorValidator::validarEstado(
                $estado
            );

            if (!$this->modelo->existe($id)) {

                Response::json([
                    "mensaje" => "El proveedor no existe"
                ], 404);

                return;
            }

            $this->modelo->cambiarEstado(
                $id,
                $estado
            );

            $mensaje = $estado === "Activo"
                ? "Proveedor reactivado correctamente"
                : "Proveedor desactivado correctamente";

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

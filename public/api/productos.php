<?php

require_once __DIR__ . "/../../app/Core/Database.php";
require_once __DIR__ . "/../../app/Core/ApiGuard.php";
require_once __DIR__ . "/../../app/Core/Response.php";
require_once __DIR__ . "/../../app/Models/Producto.php";
require_once __DIR__ . "/../../app/Controllers/ProductoController.php";

try {

    $metodo = $_SERVER["REQUEST_METHOD"];

    $metodosPermitidos = [
        "GET",
        "POST",
        "PUT",
        "DELETE",
        "PATCH"
    ];

    if (!in_array(
        $metodo,
        $metodosPermitidos,
        true
    )) {

        header("Allow: GET, POST, PUT, DELETE, PATCH");

        Response::json([
            "mensaje" => "Metodo no permitido"
        ], 405);

        exit;
    }

    $conexion = Database::conectar();

    $rolesPermitidos = $metodo === "GET"
    ? ["Administrador", "Almacenista"]
    : ["Administrador"];

$usuario = ApiGuard::proteger(
    $conexion,
    $rolesPermitidos,
    $metodo !== "GET"
);

    $modelo = new Producto($conexion);

    $controlador = new ProductoController($modelo);

    switch ($metodo) {

        case "GET":

            $controlador->listar();

            break;

        case "POST":

            $entrada = $_POST;

            if ($usuario["rol"] === "Almacenista") {

            $entrada["estado"] = "Activo";
    }

            $controlador->crear($entrada);

            break;

        case "PUT":

            $contenido = file_get_contents(
                "php://input"
            );

            try {

                $entrada = json_decode(
                    $contenido,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

            } catch (JsonException $error) {

                Response::json([
                    "mensaje" => "JSON invalido"
                ], 400);

                break;
            }

            if (
                !is_array($entrada) ||
                array_is_list($entrada)
            ) {

                Response::json([
                    "mensaje" => "Datos invalidos"
                ], 400);

                break;
            }

            $controlador->actualizar(
                 $entrada,
                $usuario["rol"] === "Administrador"
        );

            break;

        case "DELETE":

            $controlador->desactivar(
                $_GET["id"] ?? ""
            );

            break;

        case "PATCH":

            $controlador->reactivar(
                $_GET["id"] ?? ""
            );

            break;
    }

} catch (Throwable $error) {

    error_log($error->getMessage());

    Response::json([
        "mensaje" => "Error interno del servidor"
    ], 500);
}
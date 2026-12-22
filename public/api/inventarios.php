<?php

require_once __DIR__ . "/../../app/Core/Database.php";
require_once __DIR__ . "/../../app/Core/ApiGuard.php";
require_once __DIR__ . "/../../app/Core/Response.php";
require_once __DIR__ . "/../../app/Models/Inventario.php";
require_once __DIR__ . "/../../app/Controllers/InventarioController.php";

try {

    $metodo = $_SERVER["REQUEST_METHOD"];

    $permitidos = ["GET", "POST", "PUT"];

    if (!in_array($metodo, $permitidos, true)) {

        header("Allow: GET, POST, PUT");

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

    $modelo = new Inventario($conexion);

    $controlador = new InventarioController($modelo);

    if ($metodo === "GET") {

        $controlador->listar();

        exit;
    }

    // Leer los datos JSON de POST o PUT.
    try {

        $entrada = json_decode(
            file_get_contents("php://input"),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

    } catch (JsonException $error) {

        Response::json([
            "mensaje" => "JSON invalido"
        ], 400);

        exit;
    }

    if (
        !is_array($entrada) ||
        array_is_list($entrada)
    ) {

        Response::json([
            "mensaje" => "Datos invalidos"
        ], 400);

        exit;
    }

    switch ($metodo) {

        case "POST":

            $controlador->crear($entrada);

            break;

        case "PUT":

            $controlador->actualizar($entrada);

            break;
    }

} catch (Throwable $error) {

    error_log($error->getMessage());

    Response::json([
        "mensaje" => "Error interno del servidor"
    ], 500);
}
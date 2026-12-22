<?php

require_once __DIR__ . "/../../app/Core/Database.php";
require_once __DIR__ . "/../../app/Core/Response.php";
require_once __DIR__ . "/../../app/Core/ApiGuard.php";
require_once __DIR__ . "/../../app/Controllers/ProveedorController.php";

header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

try {

    $metodo = $_SERVER["REQUEST_METHOD"];

    $metodosPermitidos = [
        "GET",
        "POST",
        "PUT",
        "DELETE",
        "PATCH"
    ];

    // Rechazar metodos HTTP no permitidos.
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

    // Establecer la conexion.
    $conexion = Database::conectar();

    // Definir permisos segun la operacion.
    $rolesPermitidos = $metodo === "GET"
        ? ["Administrador", "Almacenista"]
        : ["Administrador"];

    // Verificar autenticacion, permisos y CSRF.
    $usuario = ApiGuard::proteger(
        $conexion,
        $rolesPermitidos,
        $metodo !== "GET"
    );

    // Crear los componentes del modulo.
    $modelo = new Proveedor($conexion);

    $controlador = new ProveedorController(
        $modelo
    );

    // Procesar las consultas.
    if ($metodo === "GET") {

        if (array_key_exists("id", $_GET)) {

            $controlador->consultar(
                $_GET["id"]
            );

        } else {

            $controlador->listar();
        }

        exit;
    }

    // Desactivar sin eliminar fisicamente.
    if ($metodo === "DELETE") {

        $controlador->desactivar(
            $_GET["id"] ?? ""
        );

        exit;
    }

    // Reactivar un proveedor.
    if ($metodo === "PATCH") {

        $controlador->reactivar(
            $_GET["id"] ?? ""
        );

        exit;
    }

    // POST y PUT requieren contenido JSON.
    $tipoContenido = strtolower(
        trim(
            explode(
                ";",
                $_SERVER["CONTENT_TYPE"] ?? ""
            )[0]
        )
    );

    if ($tipoContenido !== "application/json") {

        Response::json([
            "mensaje" => "Se requiere application/json"
        ], 415);

        exit;
    }

    // Leer el cuerpo de la solicitud.
    $contenido = file_get_contents(
        "php://input"
    );

    $entrada = json_decode(
        $contenido,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    // Comprobar la estructura de los datos.
    if (
        !is_array($entrada) ||
        array_is_list($entrada)
    ) {

        Response::json([
            "mensaje" => "Datos JSON invalidos"
        ], 400);

        exit;
    }

    // Ejecutar la operacion correspondiente.
    switch ($metodo) {

        case "POST":

            $controlador->crear($entrada);

            break;

        case "PUT":

            $controlador->actualizar($entrada);

            break;
    }

} catch (JsonException $error) {

    Response::json([
        "mensaje" => "JSON invalido"
    ], 400);

} catch (Throwable $error) {

    // Registrar internamente los errores inesperados.
    error_log($error->getMessage());

    Response::json([
        "mensaje" => "Error interno del servidor"
    ], 500);

} finally {

    if (isset($conexion)) {

        $conexion->close();
    }
}
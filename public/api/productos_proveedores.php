<?php

declare(strict_types=1);

require_once __DIR__ . "/../../app/Core/Database.php";

require_once __DIR__ . "/../../app/Core/Response.php";

require_once __DIR__ . "/../../app/Core/ApiGuard.php";

require_once __DIR__ . "/../../app/Controllers/ProductoProveedorController.php";

header("Cache-Control: no-store");

header("X-Content-Type-Options: nosniff");

try {

    // ========================================
    // 1. VALIDAR METODO HTTP
    // ========================================

    $metodo = $_SERVER["REQUEST_METHOD"] ?? "";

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

        return;
    }

    // ========================================
    // 2. CONEXION A MARIADB
    // ========================================

    $conexion = Database::conectar();

    // ========================================
    // 3. AUTENTICACION Y AUTORIZACION
    // ========================================

    $rolesPermitidos = $metodo === "GET"
        ? ["Administrador", "Almacenista"]
        : ["Administrador"];

    $usuario = ApiGuard::proteger(
        $conexion,
        $rolesPermitidos,
        $metodo !== "GET"
    );

    // ========================================
    // 4. CONSTRUIR CONTROLADOR
    // ========================================

    $controlador = new ProductoProveedorController(
        $conexion
    );

    // ========================================
    // 5. CONSULTAR ASOCIACIONES
    // ========================================

    if ($metodo === "GET") {

        $controlador->listar($_GET);

        return;
    }

    // ========================================
    // 6. DESACTIVAR ASOCIACION
    // ========================================

    if ($metodo === "DELETE") {

        $controlador->desactivar([
            "id_producto" =>
                $_GET["id_producto"] ?? null,

            "id_proveedor" =>
                $_GET["id_proveedor"] ?? null
        ]);

        return;
    }

    // ========================================
    // 7. REACTIVAR ASOCIACION
    // ========================================

    if ($metodo === "PATCH") {

        $controlador->reactivar([
            "id_producto" =>
                $_GET["id_producto"] ?? null,

            "id_proveedor" =>
                $_GET["id_proveedor"] ?? null
        ]);

        return;
    }

    // ========================================
    // 8. VALIDAR TIPO DE CONTENIDO
    // ========================================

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

        return;
    }

    // ========================================
    // 9. LEER CUERPO JSON
    // ========================================

    $contenido = file_get_contents("php://input");

    if ($contenido === false) {

        throw new RuntimeException(
            "No fue posible leer la solicitud"
        );
    }

    $entrada = json_decode(
        $contenido,
        false,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!$entrada instanceof stdClass) {

        Response::json([
            "mensaje" => "Datos JSON invalidos"
        ], 400);

        return;
    }

    $datos = (array) $entrada;

    // ========================================
    // 10. EJECUTAR OPERACION
    // ========================================

    switch ($metodo) {

        case "POST":

            $controlador->crear($datos);

            break;

        case "PUT":

            $controlador->actualizar($datos);

            break;
    }

} catch (JsonException $error) {

    Response::json([
        "mensaje" => "JSON invalido"
    ], 400);

} catch (Throwable $error) {

    error_log($error->getMessage());

    Response::json([
        "mensaje" => "Error interno del servidor"
    ], 500);

} finally {

    if (isset($conexion)) {

        $conexion->close();
    }
}
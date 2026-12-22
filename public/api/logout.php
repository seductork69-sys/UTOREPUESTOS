
<?php

require_once __DIR__ . "/../../app/Core/Database.php";
require_once __DIR__ . "/../../app/Core/Response.php";
require_once __DIR__ . "/../../app/Controllers/AuthController.php";

header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Allow: POST");

    Response::json([
        "mensaje" => "Metodo no permitido"
    ], 405);

    exit;
}

try {

    $conexion = Database::conectar();

    $usuario = Auth::usuarioActual(
        $conexion
    );

    if ($usuario === null) {

        Response::json([
            "mensaje" => "Debe iniciar sesion"
        ], 401);

        exit;
    }

    $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

    if (!Auth::verificarCsrf($token)) {

        Response::json([
            "mensaje" => "Token CSRF invalido"
        ], 403);

        exit;
    }

    $controlador = new AuthController(
        $conexion
    );

    Response::json(
        $controlador->logout(),
        200
    );

} catch (Throwable $error) {

    error_log($error->getMessage());

    Response::json([
        "mensaje" => "Error interno del servidor"
    ], 500);
}


<?php

require_once __DIR__ . "/../../app/Core/Database.php";
require_once __DIR__ . "/../../app/Core/Response.php";
require_once __DIR__ . "/../../app/Controllers/AuthController.php";

header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {

    header("Allow: GET");

    Response::json([
        "mensaje" => "Metodo no permitido"
    ], 405);

    exit;
}

try {

    $conexion = Database::conectar();

    $controlador = new AuthController(
        $conexion
    );

    $resultado = $controlador->sesion();

    session_write_close();

    Response::json($resultado, 200);

} catch (DomainException $error) {

    Response::json([
        "autenticado" => false,
        "mensaje" => "Debe iniciar sesion"
    ], 401);

} catch (Throwable $error) {

    error_log($error->getMessage());

    Response::json([
        "mensaje" => "Error interno del servidor"
    ], 500);
}

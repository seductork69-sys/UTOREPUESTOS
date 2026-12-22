
<?php

require_once __DIR__ . "/../../app/Core/Database.php";
require_once __DIR__ . "/../../app/Core/LoginLimiter.php";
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
        "mensaje" => "Se requiere contenido JSON"
    ], 415);

    exit;
}

try {

    $datos = json_decode(
        file_get_contents("php://input"),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (
        !is_array($datos) ||
        array_is_list($datos)
    ) {
        throw new InvalidArgumentException(
            "Datos de acceso invalidos"
        );
    }

    Auth::iniciarSesion();

    // Limite inicial de intentos por sesion.


$correo = $datos["correo"] ?? "";

if (
    !is_string($correo) ||
    strlen($correo) > 100 ||
    !filter_var(trim($correo), FILTER_VALIDATE_EMAIL)
) {
    throw new InvalidArgumentException(
        "Correo invalido"
    );
}

$conexion = Database::conectar();

$espera = LoginLimiter::reservarIntento(
    $conexion,
    $correo,
    $_SERVER["REMOTE_ADDR"] ?? "desconocida"
);

if ($espera > 0) {

    header("Retry-After: " . $espera);

    Response::json([
        "mensaje" =>
            "Demasiados intentos. Intente mas tarde",
        "reintentar_en" => $espera
    ], 429);

    exit;
}


    $controlador = new AuthController(
        $conexion
    );

    $resultado = $controlador->login($datos);

    Response::json($resultado, 200);

} catch (JsonException $error) {

    Response::json([
        "mensaje" => "JSON invalido"
    ], 400);

} catch (InvalidArgumentException $error) {

    Response::json([
        "mensaje" => $error->getMessage()
    ], 400);

} catch (DomainException $error) {

    Response::json([
        "mensaje" => "Credenciales invalidas o acceso no autorizado"
    ], 401);

} catch (Throwable $error) {

    error_log($error->getMessage());

    Response::json([
        "mensaje" => "Error interno del servidor"
    ], 500);
}

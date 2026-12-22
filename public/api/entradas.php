<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../../app/Core/Database.php";

require_once __DIR__ . "/../../app/Core/ApiGuard.php";

require_once __DIR__ .
    "/../../app/Controllers/EntradaController.php";

// Funcion para responder al cliente.

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// Verificar metodo HTTP.

$metodo = $_SERVER["REQUEST_METHOD"];

if ($metodo !== "POST") {

    header("Allow: POST");

    responder(405, [
        "mensaje" => "Metodo no permitido"
    ]);
}


// Verificar el formato recibido.

$tipoContenido = strtolower(
    trim(
        explode(
            ";",
            $_SERVER["CONTENT_TYPE"] ?? ""
        )[0]
    )
);

if ($tipoContenido !== "application/json") {

    responder(415, [
        "mensaje" => "Se requiere contenido JSON"
    ]);
}

try {

    // Decodificar los datos JSON.

    $contenido = file_get_contents("php://input");

    $datos = json_decode(
        $contenido,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($datos)) {

        throw new InvalidArgumentException(
            "Datos de entrada invalidos"
        );
    }

    // Establecer conexion.

    $conexion = Database::conectar();

    $usuario = ApiGuard::proteger(
    $conexion,
    ["Administrador", "Almacenista"],
    true
);

    $idEmpleado = (int) $usuario["id"];

    // Crear controlador.

    $controlador = new EntradaController(
        $conexion
    );

    // Ejecutar la operacion.

    $resultado = $controlador->crear(
        $datos,
        $idEmpleado
    );

    responder($resultado["reutilizada"] ? 200 : 201, $resultado);

} catch (IntentoConflicto $error) {
    responder(409, ["mensaje" => $error->getMessage()]);

} catch (JsonException $error) {

    responder(400, [
        "mensaje" => "JSON invalido"
    ]);

} catch (InvalidArgumentException $error) {

    responder(400, [
        "mensaje" => $error->getMessage()
    ]);

} catch (OutOfBoundsException $error) {

    responder(404, [
        "mensaje" => $error->getMessage()
    ]);

} catch (DomainException $error) {

    $mensaje = $error->getMessage();

    $codigo = (
        $mensaje ===
        "No se pueden registrar entradas de productos inactivos"
    ) ? 409 : 403;

    responder($codigo, [
        "mensaje" => $mensaje
    ]);

} catch (Throwable $error) {

    error_log($error->getMessage());

    responder(500, [
        "mensaje" => "Error interno del servidor"
    ]);
}
<?php

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

require_once __DIR__ . "/../../app/Core/Database.php";

require_once __DIR__ . "/../../app/Core/ApiGuard.php";

require_once __DIR__ .
    "/../../app/Controllers/SalidaController.php";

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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Allow: POST");

    responder(405, [
        "mensaje" => "Metodo no permitido"
    ]);
}

// Verificar el formato de contenido.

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

    // Decodificar datos JSON.

    $contenido = file_get_contents("php://input");

    $objeto = json_decode(
        $contenido,
        false,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_object($objeto)) {

        throw new InvalidArgumentException(
            "Datos de salida invalidos"
        );
    }

    $datos = (array) $objeto;

    // Establecer conexion.

    $conexion = Database::conectar();

    $usuario = ApiGuard::proteger(
    $conexion,
    ["Administrador", "Almacenista"],
    true
);

$idEmpleado = (int) $usuario["id"];

    // Crear controlador.

    $controlador = new SalidaController($conexion);

    // Registrar salida.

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

    $codigo = in_array(
        $mensaje,
        [
            "Stock insuficiente",
            "No se pueden registrar salidas de productos inactivos"
        ],
        true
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

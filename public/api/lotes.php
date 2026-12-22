<?php

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

require_once __DIR__ . "/../../app/Core/Database.php";
require_once __DIR__ . "/../../app/Core/ApiGuard.php";
require_once __DIR__ . "/../../app/Core/Response.php";
require_once __DIR__ . "/../../app/Controllers/LoteController.php";

// Activar excepciones de MariaDB.

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

// Funcion auxiliar para responder y terminar.

function responder(int $codigo, array $datos): void
{
    Response::json($datos, $codigo);

    exit;
}

// 1. Verificar el metodo HTTP.

if ($_SERVER["REQUEST_METHOD"] !== "GET") {

    header("Allow: GET");

    responder(405, [
        "mensaje" => "Metodo no permitido"
    ]);
}

// 2. Verificar la autenticacion.

try {

    $conexion = Database::conectar();

    $usuario = ApiGuard::proteger(
        $conexion,
        ["Administrador", "Almacenista"]
    );

// 5. Validar el identificador recibido.

    $idInventario = filter_var(
        $_GET["id_inventario"] ?? null,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 1,
                "max_range" => 2147483647
            ]
        ]
    );

    if ($idInventario === false) {

        $conexion->close();

        responder(400, [
            "mensaje" => "ID de inventario invalido"
        ]);
    }

    // 6. Establecer una lectura consistente.

    $conexion->query(
        "SET TRANSACTION ISOLATION LEVEL REPEATABLE READ"
    );

    $conexion->begin_transaction(
        MYSQLI_TRANS_START_READ_ONLY |
        MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT
    );

    try {

        // 7. Consultar el controlador.

        $controlador = new LoteController(
            $conexion
        );

        $resultado = $controlador->consultar(
            $idInventario
        );

        $conexion->commit();

    } catch (Throwable $error) {

        $conexion->rollback();

        throw $error;
    }

    $conexion->close();

    // 8. Entregar la respuesta exitosa.

    responder(200, $resultado);

} catch (InvalidArgumentException $error) {

    responder(400, [
        "mensaje" => "ID de inventario invalido"
    ]);

} catch (OutOfBoundsException $error) {

    responder(404, [
        "mensaje" => "El inventario no existe"
    ]);

} catch (Throwable $error) {

    // Registrar el error internamente.

    error_log($error->getMessage());

    responder(500, [
        "mensaje" => "Error interno del servidor"
    ]);
}
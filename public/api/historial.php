<?php

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

require_once __DIR__ . "/../../app/Core/Database.php";

require_once __DIR__ . "/../../app/Core/ApiGuard.php";

require_once __DIR__ .
    "/../../app/Controllers/HistorialController.php";

// Funcion para devolver respuestas JSON.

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

if ($_SERVER["REQUEST_METHOD"] !== "GET") {

    header("Allow: GET");

    responder(405, [
        "mensaje" => "Metodo no permitido"
    ]);
}

// Verificar autenticacion.

try {

    $conexion = Database::conectar();

    $usuario = ApiGuard::proteger(
        $conexion,
        ["Administrador", "Almacenista"]
    );

// Validar identificador recibido por GET.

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

        responder(400, [
            "mensaje" => "ID de inventario invalido"
        ]);
    }

    // Establecer una lectura consistente.

    $conexion->query(
        "SET TRANSACTION ISOLATION LEVEL REPEATABLE READ"
    );

    $conexion->begin_transaction(
        MYSQLI_TRANS_START_READ_ONLY |
        MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT
    );

    try {

        $controlador =
            new HistorialController($conexion);

        $resultado = $controlador->consultar(
            $idInventario
        );

        $conexion->commit();

    } catch (Throwable $error) {

        $conexion->rollback();

        throw $error;
    }

    $conexion->close();

    responder(
        $resultado["codigo"],
        $resultado["datos"]
    );

} catch (Throwable $error) {

    error_log($error->getMessage());

    responder(500, [
        "mensaje" => "Error interno del servidor"
    ]);
}

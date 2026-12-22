
<?php

require_once __DIR__ . "/../../app/Core/Database.php";
require_once __DIR__ . "/../../app/Core/Response.php";
require_once __DIR__ . "/../../app/Core/ApiGuard.php";
require_once __DIR__ . "/../../app/Controllers/EmpleadoController.php";

header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

$metodo = $_SERVER["REQUEST_METHOD"];

if (!in_array(
    $metodo,
    ["GET", "POST", "PUT", "PATCH"],
    true
)) {

    header("Allow: GET, POST, PUT, PATCH");

    Response::json([
        "mensaje" => "Metodo no permitido"
    ], 405);

    exit;
}

try {

    $conexion = Database::conectar();

    // Reutilizar la seguridad de AUTH-002.

    $usuario = ApiGuard::proteger(
        $conexion,
        ["Administrador"],
        $metodo !== "GET"
    );

    $idResponsable = (int) $usuario["id"];

    $controlador = new EmpleadoController(
        $conexion
    );

    // Las consultas no necesitan cuerpo JSON.

    if ($metodo === "GET") {

        Response::json(
            $controlador->listar(),
            200
        );

        exit;
    }

    // Verificar formato de las escrituras.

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

    $entrada = json_decode(
        file_get_contents("php://input"),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (
        !is_array($entrada) ||
        array_is_list($entrada)
    ) {
        throw new InvalidArgumentException(
            "Datos JSON invalidos"
        );
    }

    switch ($metodo) {

        case "POST":

            Response::json(
                $controlador->crear(
                    $entrada,
                    $idResponsable
                ),
                201
            );

            break;

        case "PUT":

            Response::json(
                $controlador->actualizar(
                    $entrada,
                    $idResponsable
                ),
                200
            );

            break;

        case "PATCH":

            Response::json(
                $controlador->modificar(
                    $entrada,
                    $idResponsable
                ),
                200
            );

            break;
    }

} catch (
    InvalidArgumentException | JsonException $error
) {

    Response::json([
        "mensaje" => "Datos invalidos",
        "detalle" => $error->getMessage()
    ], 400);

} catch (OutOfBoundsException $error) {

    Response::json([
        "mensaje" => $error->getMessage()
    ], 404);

} catch (DomainException $error) {

    Response::json([
        "mensaje" => $error->getMessage()
    ], 403);

} catch (mysqli_sql_exception $error) {

    if ((int) $error->getCode() === 1062) {

        Response::json([
            "mensaje" =>
                "El documento o correo ya esta registrado"
        ], 409);

    } else {

        error_log($error->getMessage());

        Response::json([
            "mensaje" => "Error interno del servidor"
        ], 500);
    }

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

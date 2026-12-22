<?php

declare(strict_types=1);

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../../app/Core/Database.php';
require_once __DIR__ . '/../../app/Core/ApiGuard.php';
require_once __DIR__ . '/../../app/Core/Response.php';
require_once __DIR__ . '/../../app/Controllers/CompraController.php';
require_once __DIR__ . '/../../app/Services/ExpedienteRecepcion.php';

$metodo = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($metodo, ['GET','POST','PATCH'], true)) {
    header('Allow: GET, POST, PATCH');
    Response::json(['mensaje'=>'Método no permitido'], 405);
    return;
}

try {
    $conexion = Database::conectar();
    $usuario = ApiGuard::proteger($conexion,
        $metodo === 'POST' ? ['Administrador', 'Almacenista'] : ['Administrador'], $metodo !== 'GET');
    $actor = CompraValidator::validarId($usuario['id']);
    $modelo = new ExpedienteRecepcion($conexion);
    if ($metodo === 'GET') {
        Response::json(['expedientes' => $modelo->listar(CompraValidator::validarId($_GET['id_compra'] ?? null))]);
        return;
    }

    CompraController::exigirTipoJson($_SERVER['CONTENT_TYPE'] ?? '');
    $contenido = file_get_contents('php://input', false, null, 0, CompraController::MAX_BYTES_JSON + 1);
    if ($contenido === false) {
        throw new RuntimeException('No se pudo leer el cuerpo');
    }
    $entrada = CompraController::decodificarJson($contenido);
    if ($metodo === 'POST') {
        Response::json($modelo->preparar($entrada, $actor));
        return;
    }
    if (($entrada['accion'] ?? null) === 'cerrar') {
        $cierre = $modelo->cerrar(CompraValidator::validarId($entrada['id_expediente'] ?? null), $actor,
            $entrada['motivo'] ?? null, $entrada['evidencia'] ?? null);
        Response::json($cierre, $cierre['cierre_nuevo'] ? 201 : 200);
        return;
    }
    if (array_key_exists('accion', $entrada)) {
        throw new InvalidArgumentException('Acción de expediente no válida');
    }

    Response::json($modelo->revisar(CompraValidator::validarId($entrada['id_expediente'] ?? null),
        $actor, $entrada['motivo'] ?? null), 201);
} catch (CompraHttpException $error) {
    Response::json(['mensaje' => $error->getMessage()], $error->getCode());
} catch (InvalidArgumentException $error) {
    Response::json(['mensaje' => $error->getMessage()], 400);
} catch (OutOfBoundsException $error) {
    Response::json(['mensaje' => $error->getMessage()], 404);
} catch (CierreRecepcionException $error) {
    Response::json(['mensaje' => $error->getMessage()], $error->getCode());
} catch (IntentoConflicto $error) {
    Response::json(['mensaje' => $error->getMessage()], 409);
} catch (Throwable $error) {
    error_log('ExpedienteRecepcion: ' . get_class($error) . ' código=' . $error->getCode());
    Response::json(['mensaje' => 'Error interno del servidor'], 500);
}

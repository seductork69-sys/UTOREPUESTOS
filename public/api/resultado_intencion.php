<?php

declare(strict_types=1);

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/../../app/Core/Database.php';
require_once __DIR__ . '/../../app/Core/ApiGuard.php';
require_once __DIR__ . '/../../app/Core/Response.php';
require_once __DIR__ . '/../../app/Services/IntentoOperacion.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    Response::json(['mensaje'=>'Método no permitido'], 405);
    return;
}

try {
    $db = Database::conectar();
    $usuario = ApiGuard::proteger($db, ['Administrador', 'Almacenista'], true);
    $crudo = file_get_contents('php://input', false, null, 0, 2049);
    if ($crudo === false || strlen($crudo) > 2048) {
        Response::json(['mensaje'=>'Cuerpo demasiado grande'], 413);
        return;
    }
    $datos = json_decode($crudo, true, 16, JSON_THROW_ON_ERROR);
    $tipo = $datos['tipo'] ?? null;
    if (!in_array($tipo, ['entrada','salida','orden'], true)) {
        throw new InvalidArgumentException('Tipo de intención no válido');
    }
    if ($tipo === 'orden' && $usuario['rol'] !== 'Administrador') {
        Response::json(['mensaje'=>'Permiso requerido'], 403);
        return;
    }
    $clave = IntentoOperacion::clave($datos['clave'] ?? null);
    $stmt = $db->prepare(
        'SELECT Resultado FROM polish_intencion WHERE Clave=? AND Tipo=? AND Id_empleado=?'
    );
    try {
        $stmt->execute([$clave, $tipo, (int) $usuario['id']]);
        $fila = $stmt->get_result()->fetch_assoc();
    } finally {
        $stmt->close();
    }
    if ($fila === null || $fila['Resultado'] === null) {
        Response::json(['estado'=>'indeterminado']);
        return;
    }
    Response::json(['estado'=>'confirmado','resultado'=>json_decode($fila['Resultado'], true, 512, JSON_THROW_ON_ERROR)]);
} catch (InvalidArgumentException | JsonException $error) {
    Response::json(['mensaje'=>'Datos de intención inválidos'], 400);
} catch (Throwable $error) {
    error_log('Consulta de intención: ' . get_class($error) . ' código=' . $error->getCode());
    Response::json(['mensaje'=>'No se pudo consultar el resultado'], 500);
}

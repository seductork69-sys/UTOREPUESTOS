<?php

declare(strict_types=1);

// Adaptador HTTP exclusivo de recepciones. Sin reglas de negocio ni SQL.
final class RecepcionApi
{
    public static function ejecutar(): void
    {
        // Evitar que errores PHP expongan detalles internos en la respuesta.
        ini_set('display_errors', '0');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        require_once __DIR__ . '/../Core/Response.php';
        $conexion = null;
        try {
            require_once __DIR__ . '/RecepcionController.php';
            $metodo = $_SERVER['REQUEST_METHOD'] ?? '';
            $permitidos = RecepcionController::METODOS;
            if (!in_array($metodo, $permitidos, true)) {
                header('Allow: ' . implode(', ', $permitidos));
                Response::json(['mensaje' => 'Metodo no permitido'], 405);
                return;
            }

            require_once __DIR__ . '/../Core/Database.php';
            require_once __DIR__ . '/../Core/ApiGuard.php';
            require_once __DIR__ . '/../Services/RecepcionService.php';
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $conexion = Database::conectar();
            $escritura = $metodo !== 'GET';
            $usuario = ApiGuard::proteger(
                $conexion,
                ['Administrador', 'Almacenista'],
                $escritura
            );
            // La identidad procede exclusivamente del guard; no de la solicitud.
            $idEmpleado = filter_var($usuario['id'] ?? null, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
            if ($idEmpleado === false) {
                throw new RuntimeException('Identidad autenticada inconsistente');
            }

            try {
                $query = $_SERVER['QUERY_STRING'] ?? '';
                if ($escritura) {
                    if ($query !== '') {
                        throw new CompraHttpException('Use el cuerpo JSON para esta operacion', 400);
                    }
                    CompraController::exigirTipoJson($_SERVER['CONTENT_TYPE'] ?? '');
                    $datos = CompraController::decodificarJson(self::leerCuerpo());
                } else {
                    $datos = RecepcionController::consulta($query);
                }
                $controlador = new RecepcionController(new RecepcionService($conexion));
                $resultado = $controlador->ejecutar($metodo, $datos, $idEmpleado);
                Response::json($resultado['datos'], $resultado['codigo']);
            } catch (CompraHttpException $error) {
                if (!in_array($error->getCode(), [400, 405, 413, 415], true)) {
                    throw $error;
                }
                if ($error->getCode() === 405) {
                    header('Allow: ' . implode(', ', $permitidos));
                }
                Response::json(['mensaje' => $error->getMessage()], $error->getCode());
            } catch (InvalidArgumentException $error) {
                Response::json(['mensaje' => 'Datos de recepcion invalidos'], 400);
            } catch (RecepcionServiceException $error) {
                if (!in_array($error->getCode(), [403, 404, 409], true)) {
                    throw $error;
                }
                $datos = ['mensaje' => $error->getMessage()];
                if ($error->getMessage() === 'Intención de recepción cerrada sin ejecución') {
                    $datos['codigo'] = 'recepcion_cerrada_sin_ejecucion';
                }
                Response::json($datos, $error->getCode());
            }
        } catch (Throwable $error) {
            // Nunca devolver SQL, trazas ni credenciales; log sin mensaje privado.
            error_log('RecepcionApi: ' . get_class($error) . ' codigo=' . $error->getCode());
            Response::json(['mensaje' => 'Error interno del servidor'], 500);
        } finally {
            // El servicio puede haber descartado ya una conexion inutilizable.
            // ApiGuard puede llamar exit; PHP cierra recursos al terminar la peticion.
            if ($conexion instanceof mysqli) {
                try {
                    $conexion->close();
                } catch (Throwable $error) {
                    error_log('RecepcionApi: conexion no disponible al cerrar');
                }
            }
        }
    }

    private static function leerCuerpo(): string
    {
        // Leer como maximo limite + 1 byte; no confiar en Content-Length.
        $contenido = file_get_contents('php://input', false, null, 0,
            CompraController::MAX_BYTES_JSON + 1);
        if ($contenido === false) {
            throw new RuntimeException('No fue posible leer la solicitud');
        }
        return $contenido;
    }
}

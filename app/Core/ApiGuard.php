
<?php

require_once __DIR__ . "/Auth.php";
require_once __DIR__ . "/Response.php";

class ApiGuard
{
    public static function proteger(
        mysqli $conexion,
        array $rolesPermitidos,
        bool $requiereCsrf = false
    ): array
    {
        header("Cache-Control: no-store");
        header("X-Content-Type-Options: nosniff");

        // Verificar la sesion del empleado.

        $usuario = Auth::usuarioActual(
            $conexion
        );

        if ($usuario === null) {

            Response::json([
                "mensaje" => "Debe iniciar sesion"
            ], 401);

            exit;
        }

        // Verificar los permisos del empleado.

        if (!in_array(
            $usuario["rol"],
            $rolesPermitidos,
            true
        )) {

            Response::json([
                "mensaje" => "No tiene permisos para esta operacion"
            ], 403);

            exit;
        }

        // Verificar el token CSRF cuando corresponda.

        if ($requiereCsrf) {

            $token =
                $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

            if (
                !is_string($token) ||
                !Auth::verificarCsrf($token)
            ) {

                Response::json([
                    "mensaje" => "Token CSRF invalido"
                ], 403);

                exit;
            }
        }

        // Guardar los cambios y liberar la sesion.

        session_write_close();

        // Entregar la identidad del empleado autorizado.

        return $usuario;
    }
}

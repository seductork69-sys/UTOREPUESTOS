
<?php

require_once __DIR__ . "/../Models/Usuario.php";

class Auth
{
    private const TIEMPO_INACTIVIDAD = 1800;

    private const TIEMPO_MAXIMO = 28800;

    private const ROLES_PERMITIDOS = [
        "Administrador",
        "Almacenista"
    ];

    public static function iniciarSesion(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set("session.use_strict_mode", "1");
        ini_set("session.use_only_cookies", "1");
        ini_set("session.use_trans_sid", "0");

        $https = !empty($_SERVER["HTTPS"]) &&
            $_SERVER["HTTPS"] !== "off";

        session_set_cookie_params([
            "lifetime" => 0,
            "path" => "/",
            "secure" => $https,
            "httponly" => true,
            "samesite" => "Lax"
        ]);

        if (!session_start()) {
            throw new RuntimeException(
                "No fue posible iniciar la sesion"
            );
        }
    }

    public static function rolPermitido(
        string $rol
    ): bool
    {
        return in_array(
            $rol,
            self::ROLES_PERMITIDOS,
            true
        );
    }

    public static function autenticar(
        array $usuario
    ): void
    {
        self::iniciarSesion();

        if (
            $usuario["estado"] !== "Activo" ||
            !self::rolPermitido($usuario["rol"])
        ) {
            throw new DomainException(
                "Empleado sin acceso autorizado"
            );
        }

        if (!session_regenerate_id(true)) {
            throw new RuntimeException(
                "No fue posible regenerar la sesion"
            );
        }

        $_SESSION = [
             "id_usuario" => (int) $usuario["id"],
             "version_sesion" => (string) $usuario["version_sesion"],
             "csrf_token" => bin2hex(random_bytes(32)),
             "huella_clave" => hash(
             "sha256",
             $usuario["clave_hash"]
     ),
            "inicio_sesion" => time(),
            "ultima_actividad" => time()
    ];
    }

    public static function usuarioActual(
        mysqli $conexion
    ): ?array
    {
        self::iniciarSesion();

        $id = filter_var(
            $_SESSION["id_usuario"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($id === false) {
            return null;
        }

        $inicio = $_SESSION["inicio_sesion"] ?? null;

        $ultimaActividad =
            $_SESSION["ultima_actividad"] ?? null;

        if (
            !is_int($inicio) ||
            !is_int($ultimaActividad) ||
            time() - $ultimaActividad >=
                self::TIEMPO_INACTIVIDAD ||
            time() - $inicio >=
                self::TIEMPO_MAXIMO
        ) {
            self::cerrarSesion();

            return null;
        }

        $modelo = new Usuario($conexion);

        $usuario = $modelo->buscarEmpleadoPorId($id);

        if (
            $usuario === null ||
            $usuario["estado"] !== "Activo" ||
            !self::rolPermitido($usuario["rol"])
        ) {
            self::cerrarSesion();

            return null;
        }

       // Invalidar sesiones anteriores si cambio la contrasena.

        $huellaSesion = $_SESSION["huella_clave"] ?? "";

        $huellaActual = hash(
            "sha256",
            $usuario["clave_hash"]
        );

        if (
            !isset($_SESSION["version_sesion"]) ||
            $_SESSION["version_sesion"] !== (string) $usuario["version_sesion"] ||
            !is_string($huellaSesion) ||
            !hash_equals($huellaActual, $huellaSesion)
            ) {
                self::cerrarSesion();

            return null;
        }

// No entregar el hash a otros componentes.

unset($usuario["clave_hash"], $usuario["version_sesion"]);

$_SESSION["ultima_actividad"] = time();

return $usuario;
    }

    public static function verificarCsrf(
        string $tokenRecibido
    ): bool
    {
        self::iniciarSesion();

        $tokenSesion = $_SESSION["csrf_token"] ?? "";

        return is_string($tokenSesion) &&
            $tokenSesion !== "" &&
            $tokenRecibido !== "" &&
            hash_equals(
                $tokenSesion,
                $tokenRecibido
            );
    }

    public static function cerrarSesion(): void
    {
        self::iniciarSesion();

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {

            $parametros = session_get_cookie_params();

            setcookie(session_name(), "", [
                "expires" => time() - 42000,
                "path" => $parametros["path"],
                "domain" => $parametros["domain"],
                "secure" => $parametros["secure"],
                "httponly" => $parametros["httponly"],
                "samesite" => "Lax"
            ]);
        }

        if (!session_destroy()) {
            throw new RuntimeException(
                "No fue posible cerrar la sesion"
            );
        }
    }
}

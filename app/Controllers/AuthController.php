
<?php

require_once __DIR__ . "/../Core/Auth.php";
require_once __DIR__ . "/../Models/Usuario.php";

class AuthController
{
    private mysqli $conexion;
    private Usuario $modelo;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;

        $this->modelo = new Usuario($conexion);
    }

    public function login(array $datos): array
    {
        $correo = $datos["correo"] ?? "";
        $clave = $datos["clave"] ?? "";

        if (
            !is_string($correo) ||
            !is_string($clave)
        ) {
            throw new InvalidArgumentException(
                "Datos de acceso invalidos"
            );
        }

        $correo = trim($correo);

        if (
            !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
            strlen($correo) > 100 ||
            $clave === "" ||
            strlen($clave) > 72 ||
            strpos($clave, "\0") !== false
        ) {
            throw new InvalidArgumentException(
                "Correo o contrasena invalidos"
            );
        }

        // Buscar exclusivamente empleados.

        $usuario = $this->modelo
            ->buscarEmpleadoPorCorreo($correo);

        // Hash auxiliar para evitar diferencias
        // evidentes de tiempo cuando no existe el correo.

        $hashAuxiliar =
            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

        $hash = $usuario["clave_hash"]
            ?? $hashAuxiliar;

        $claveValida = password_verify(
            $clave,
            $hash
        );

        // Verificar credenciales.

        if (
            $usuario === null ||
            !$claveValida
        ) {
            throw new DomainException(
                "Credenciales invalidas o acceso no autorizado"
            );
        }

        // Verificar estado y rol.

        if (
            $usuario["estado"] !== "Activo" ||
            !Auth::rolPermitido($usuario["rol"])
        ) {
            throw new DomainException(
                "Credenciales invalidas o acceso no autorizado"
            );
        }

        // Crear la sesion autenticada.

        Auth::autenticar($usuario);

        return [
            "mensaje" => "Inicio de sesion exitoso",
            "usuario" => [
                "id" => (int) $usuario["id"],
                "nombre" => $usuario["nombre"],
                "correo" => $usuario["correo"],
                "rol" => $usuario["rol"]
            ],
            "csrf_token" => $_SESSION["csrf_token"]
        ];
    }

    public function sesion(): array
    {
        $usuario = Auth::usuarioActual(
            $this->conexion
        );

        if ($usuario === null) {
            throw new DomainException(
                "Debe iniciar sesion"
            );
        }

        return [
            "autenticado" => true,
            "usuario" => [
                "id" => (int) $usuario["id"],
                "nombre" => $usuario["nombre"],
                "correo" => $usuario["correo"],
                "rol" => $usuario["rol"]
            ],
            "csrf_token" => $_SESSION["csrf_token"]
        ];
    }

    public function logout(): array
    {
        Auth::cerrarSesion();

        return [
            "mensaje" => "Sesion cerrada correctamente"
        ];
    }
}

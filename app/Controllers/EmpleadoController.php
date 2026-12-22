<?php

require_once __DIR__ . "/../Models/Empleado.php";
require_once __DIR__ . "/../Validators/EmpleadoValidator.php";
require_once __DIR__ . "/../Validators/IdentificadorValidator.php";
require_once __DIR__ . "/../Validators/PasswordValidator.php";

class EmpleadoController
{
    private Empleado $modelo;

    public function __construct(mysqli $conexion)
    {
        $this->modelo = new Empleado($conexion);
    }

    public function listar(): array
    {
        return $this->modelo->listar();
    }

    public function crear(
        array $entrada,
        int $idResponsable
    ): array
    {
        $datos = $this->validarDatos($entrada);

        $datos["clave"] = PasswordValidator::validar(
            $entrada["clave"] ?? null
        );
        PasswordValidator::validarContexto($datos["clave"], $datos);

        $id = $this->modelo->crear(
            $datos,
            $idResponsable
        );

        return [
            "mensaje" => "Empleado creado correctamente",
            "id" => $id
        ];
    }

    public function actualizar(
        array $entrada,
        int $idResponsable
    ): array
    {
        $id = $this->validarId(
            $entrada["id"] ?? null
        );

        $datos = $this->validarDatos($entrada);

        $this->modelo->actualizar(
            $id,
            $datos,
            $idResponsable
        );

        return [
            "mensaje" => "Empleado actualizado correctamente"
        ];
    }

    public function modificar(
        array $entrada,
        int $idResponsable
    ): array
    {
        $id = $this->validarId(
            $entrada["id"] ?? null
        );

        $accion = $entrada["accion"] ?? "";

        switch ($accion) {

            case "estado":

                $estado = $entrada["estado"] ?? "";

                if (!in_array(
                    $estado,
                    ["Activo", "Inactivo"],
                    true
                )) {
                    throw new InvalidArgumentException(
                        "Estado invalido"
                    );
                }

                $this->modelo->cambiarEstado(
                    $id,
                    $estado,
                    $idResponsable
                );

                return [
                    "mensaje" =>
                        "Estado actualizado correctamente"
                ];

            case "clave":

                $clave = PasswordValidator::validar(
                    $entrada["clave"] ?? null
                );

                $this->modelo->cambiarClave(
                    $id,
                    $clave,
                    $idResponsable
                );

                return [
                    "mensaje" =>
                        "Contrasena actualizada correctamente"
                ];

            default:

                throw new InvalidArgumentException(
                    "Accion no permitida"
                );
        }
    }

    // Validacion de informacion personal.

    private function validarDatos(array $entrada): array
    {
        $nombre = EmpleadoValidator::validarNombre($entrada["nombre"] ?? null);
        $documento = EmpleadoValidator::validarDocumento($entrada["documento"] ?? null);

        $correo = $this->texto(
            $entrada["correo"] ?? null,
            100,
            "Correo"
        );

        if (!filter_var(
            $correo,
            FILTER_VALIDATE_EMAIL
        )) {
            throw new InvalidArgumentException(
                "Correo electronico invalido"
            );
        }

        $telefono = EmpleadoValidator::validarTelefono($entrada["telefono"] ?? null);

        $rol = $entrada["rol"] ?? "";

        if (!in_array(
            $rol,
            ["Administrador", "Almacenista"],
            true
        )) {
            throw new InvalidArgumentException(
                "Rol no permitido"
            );
        }

        return [
            "nombre" => $nombre,
            "documento" => $documento,
            "correo" => strtolower($correo),
            "telefono" => $telefono,
            "rol" => $rol
        ];
    }

    // Validar campos de texto obligatorios.

    private function texto(
        mixed $valor,
        int $maximo,
        string $campo
    ): string
    {
        if (!is_string($valor)) {

            throw new InvalidArgumentException(
                $campo . " invalido"
            );
        }

        $valor = trim($valor);

        if (
            $valor === "" ||
            mb_strlen($valor, "UTF-8") > $maximo
        ) {
            throw new InvalidArgumentException(
                $campo . " invalido"
            );
        }

        return $valor;
    }

    // Validar identificador.

    private function validarId(mixed $valor): int
    {
        return IdentificadorValidator::validarIntPositivo(
            $valor,
            "Identificador invalido"
        );
    }
}

<?php

require_once __DIR__ . "/../Services/EntradaService.php";

class EntradaController
{
    private EntradaService $servicio;

    public function __construct(mysqli $conexion)
    {
        $this->servicio = new EntradaService($conexion);
    }

    public function crear(
        array $datos,
        int $idEmpleado
    ): array
    {
        return $this->servicio->registrar(
            $datos,
            $idEmpleado
        );
    }
}
<?php

require_once __DIR__ . "/../Services/SalidaService.php";

class SalidaController
{
    private SalidaService $servicio;

    public function __construct(mysqli $conexion)
    {
        $this->servicio = new SalidaService($conexion);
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

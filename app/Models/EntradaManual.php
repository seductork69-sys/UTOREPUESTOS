<?php

class EntradaManual
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Registrar el responsable de una entrada.
    public function crear(
        int $idLote,
        int $idEmpleado,
        string $motivo
    ): int
    {
        $sql = "INSERT INTO entrada_manual
                    (
                        Id_lote,
                        Id_empleado,
                        Motivo
                    )
                VALUES (?, ?, ?)";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param(
                "iis",
                $idLote,
                $idEmpleado,
                $motivo
            );

            $consulta->execute();

            return (int) $this->conexion->insert_id;

        } finally {

            $consulta->close();
        }
    }
}
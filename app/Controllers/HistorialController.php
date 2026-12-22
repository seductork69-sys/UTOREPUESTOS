<?php

require_once __DIR__ . "/../Models/Historial.php";

class HistorialController
{
    private Historial $modelo;

    public function __construct(mysqli $conexion)
    {
        $this->modelo = new Historial($conexion);
    }

    public function consultar(int $idInventario): array
    {
        if ($idInventario <= 0) {

            return [
                "codigo" => 400,
                "datos" => [
                    "mensaje" => "ID de inventario invalido"
                ]
            ];
        }

        $stock = $this->modelo->obtenerStock(
            $idInventario
        );

        if ($stock === null) {

            return [
                "codigo" => 404,
                "datos" => [
                    "mensaje" => "El inventario no existe"
                ]
            ];
        }

        $movimientos = $this->modelo
            ->obtenerPorInventario($idInventario);

        $entradas = 0;
        $salidas = 0;

        foreach ($movimientos as &$movimiento) {

            $movimiento["id_registro"] =
                (int) $movimiento["id_registro"];

            $movimiento["id_inventario"] =
                (int) $movimiento["id_inventario"];

            $movimiento["id_lote"] =
                (int) $movimiento["id_lote"];

            $movimiento["id_empleado"] =
                (int) $movimiento["id_empleado"];

            $movimiento["cantidad"] =
                (int) $movimiento["cantidad"];

            if ($movimiento["tipo"] === "ENTRADA") {

                $entradas += $movimiento["cantidad"];

            } elseif ($movimiento["tipo"] === "SALIDA") {

                $salidas += $movimiento["cantidad"];
            }
        }

        unset($movimiento);

        return [
            "codigo" => 200,

            "datos" => [

                "mensaje" => "Historial consultado correctamente",

                "id_inventario" => $idInventario,

                "id_producto" => (int) $stock["id_producto"],

                "ubicacion" => $stock["ubicacion"],

                "resumen" => [

                    "entradas" => $entradas,

                    "salidas" => $salidas,

                    "stock_actual" =>
                        (int) $stock["stock_actual"],

                    "stock_minimo" =>
                        (int) $stock["stock_minimo"],

                    "total_registros" =>
                        count($movimientos)
                ],

                "movimientos" => $movimientos
            ]
        ];
    }
}

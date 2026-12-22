<?php

require_once __DIR__ . "/../Models/Lote.php";

class LoteController
{
    private mysqli $conexion;

    private Lote $modeloLote;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;

        $this->modeloLote = new Lote($conexion);
    }

    // Consultar los lotes y su valoracion.

    public function consultar(int $idInventario): array
    {
        if (
            $idInventario <= 0 ||
            $idInventario > 2147483647
        ) {
            throw new InvalidArgumentException(
                "ID de inventario invalido"
            );
        }

        // Verificar que el inventario exista.

        $inventario = $this->obtenerInventario(
            $idInventario
        );

        if ($inventario === null) {

            throw new OutOfBoundsException(
                "El inventario no existe"
            );
        }

        // Recuperar los lotes y los indicadores.

        $lotes = $this->modeloLote
            ->listarPorInventario($idInventario);

        $resumen = $this->modeloLote
            ->obtenerValoracion($idInventario);

        // Normalizar los datos del inventario.

        $inventario["id_inventario"] =
            (int) $inventario["id_inventario"];

        $inventario["id_producto"] =
            (int) $inventario["id_producto"];

        $inventario["stock_minimo"] =
            (int) $inventario["stock_minimo"];

        // Normalizar los indicadores.

        $camposEnteros = [
            "total_lotes",
            "lotes_disponibles",
            "lotes_agotados",
            "unidades_iniciales",
            "unidades_disponibles"
        ];

        foreach ($camposEnteros as $campo) {

            $resumen[$campo] =
                (int) $resumen[$campo];
        }

        // Conservar la precision monetaria.

        $resumen["valor_inicial"] =
            (string) $resumen["valor_inicial"];

        $resumen["valor_actual"] =
            (string) $resumen["valor_actual"];

        // Normalizar los datos de cada lote.

        foreach ($lotes as $indice => $lote) {

            $camposLote = [
                "id_lote",
                "id_producto",
                "id_inventario",
                "cantidad_inicial",
                "stock_actual"
            ];

            foreach ($camposLote as $campo) {

                $lotes[$indice][$campo] =
                    (int) $lote[$campo];
            }

            $lotes[$indice]["costo_unitario"] =
                (string) $lote["costo_unitario"];

            $lotes[$indice]["valor_inicial"] =
                (string) $lote["valor_inicial"];

            $lotes[$indice]["valor_actual"] =
                (string) $lote["valor_actual"];

            $lotes[$indice]["estado"] =
                (int) $lote["stock_actual"] > 0
                    ? "DISPONIBLE"
                    : "AGOTADO";
        }

        return [
            "inventario" => $inventario,
            "resumen" => $resumen,
            "lotes" => $lotes
        ];
    }

    // Consultar la informacion del inventario.

    private function obtenerInventario(int $id): ?array
    {
        $sql = "
            SELECT
                i.Id_inventario AS id_inventario,
                i.Id_producto AS id_producto,
                p.Codigo AS codigo,
                p.Nombre AS nombre,
                i.Stock_minimo AS stock_minimo,
                i.Ubicacion AS ubicacion

            FROM inventario AS i

            INNER JOIN producto AS p
                ON i.Id_producto = p.Id_producto

            WHERE i.Id_inventario = ?
        ";

        $consulta = $this->conexion->prepare($sql);

        try {

            $consulta->bind_param("i", $id);

            $consulta->execute();

            return $consulta
                ->get_result()
                ->fetch_assoc();

        } finally {

            $consulta->close();
        }
    }
}
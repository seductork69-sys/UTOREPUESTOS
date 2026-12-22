
<?php

class LoginLimiter
{
    private const VENTANA = 300;

    public static function reservarIntento(
        mysqli $conexion,
        string $correo,
        string $ip
    ): int
    {
        $correo = strtolower(trim($correo));

        $limites = [
            [
                hash("sha256", "ip:" . $ip),
                30
            ],
            [
                hash("sha256", "correo:" . $correo),
                5
            ],
            [
                hash("sha256", "correo-ip:" . $correo . "|" . $ip),
                5
            ]
        ];

        $conexion->begin_transaction();

        try {

            $ahora = time();

            $fechaActual = gmdate(
                "Y-m-d H:i:s",
                $ahora
            );

            $registros = [];

            foreach ($limites as [$clave, $maximo]) {

                // Crear el registro si no existe.

                $stmt = $conexion->prepare("
                    INSERT INTO intento_login (
                        Clave_limite,
                        Intentos,
                        Inicio_ventana
                    )
                    VALUES (?, 0, ?)
                    ON DUPLICATE KEY UPDATE
                        Clave_limite = Clave_limite
                ");

                $stmt->bind_param(
                    "ss",
                    $clave,
                    $fechaActual
                );

                $stmt->execute();
                $stmt->close();

                // Bloquear el registro durante la transaccion.

                $stmt = $conexion->prepare("
                    SELECT
                        Intentos,
                        Inicio_ventana,
                        Bloqueado_hasta
                    FROM intento_login
                    WHERE Clave_limite = ?
                    FOR UPDATE
                ");

                $stmt->bind_param("s", $clave);

                $stmt->execute();

                $registro = $stmt
                    ->get_result()
                    ->fetch_assoc();

                $stmt->close();

                $bloqueadoHasta =
                    $registro["Bloqueado_hasta"] !== null
                    ? strtotime(
                        $registro["Bloqueado_hasta"] . " UTC"
                    )
                    : 0;

                if ($bloqueadoHasta > $ahora) {

                    $conexion->rollback();

                    return $bloqueadoHasta - $ahora;
                }

                $inicio = strtotime(
                    $registro["Inicio_ventana"] . " UTC"
                );

                $intentos = (int) $registro["Intentos"];

                if (
                    $ahora - $inicio >= self::VENTANA ||
                    $bloqueadoHasta > 0
                ) {
                    $intentos = 0;
                    $inicio = $ahora;
                }

                $registros[] = [
                    "clave" => $clave,
                    "maximo" => $maximo,
                    "intentos" => $intentos,
                    "inicio" => $inicio
                ];
            }

            // Registrar el intento antes de verificar la clave.

            foreach ($registros as $registro) {

                $intentos = $registro["intentos"] + 1;

                $inicio = gmdate(
                    "Y-m-d H:i:s",
                    $registro["inicio"]
                );

                $bloqueo = null;

                if ($intentos >= $registro["maximo"]) {

                    $bloqueo = gmdate(
                        "Y-m-d H:i:s",
                        $ahora + self::VENTANA
                    );
                }

                $clave = $registro["clave"];

                $stmt = $conexion->prepare("
                    UPDATE intento_login
                    SET Intentos = ?,
                        Inicio_ventana = ?,
                        Bloqueado_hasta = ?
                    WHERE Clave_limite = ?
                ");

                $stmt->bind_param(
                    "isss",
                    $intentos,
                    $inicio,
                    $bloqueo,
                    $clave
                );

                $stmt->execute();
                $stmt->close();
            }

            $conexion->commit();

            return 0;

        } catch (Throwable $error) {

            $conexion->rollback();

            throw $error;
        }
    }
}

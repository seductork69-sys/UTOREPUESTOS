<?php

declare(strict_types=1);

final class IntentoConflicto extends RuntimeException {}

final class IntentoOperacion
{
    public static function clave(mixed $valor): string
    {
        if (!is_string($valor) || !preg_match(
            '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i',
            $valor
        )) {
            throw new InvalidArgumentException('Se requiere un identificador de intento UUID válido');
        }

        return strtolower($valor);
    }

    /** El servicio ya abrió la transacción y verificó al actor actual. */
    public static function ejecutar(
        mysqli $conexion, string $tipo, int $actor, string $clave, array $datos, callable $operacion
    ): array {
        $huella = hash('sha256', json_encode($datos, JSON_THROW_ON_ERROR));
        $alta = $conexion->prepare(
            'INSERT INTO polish_intencion (Clave, Tipo, Id_empleado, Huella) VALUES (?, ?, ?, ?)'
        );
        $nueva = true;
        try {
            $alta->execute([$clave, $tipo, $actor, $huella]);
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                throw $error;
            }
            $nueva = false;
        } finally {
            $alta->close();
        }

        if (!$nueva) {
            $buscar = $conexion->prepare(
                'SELECT Tipo, Id_empleado, Huella, Resultado FROM polish_intencion WHERE Clave = ? FOR UPDATE'
            );
            try {
                $buscar->execute([$clave]);
                $fila = $buscar->get_result()->fetch_assoc();
            } finally {
                $buscar->close();
            }

            if ($fila === null || $fila['Resultado'] === null) {
                throw new RuntimeException('Resultado de intención inconsistente');
            }
            if ($fila['Tipo'] !== $tipo || (int) $fila['Id_empleado'] !== $actor ||
                !hash_equals($fila['Huella'], $huella)) {
                throw new IntentoConflicto('La clave ya corresponde a otra intención');
            }

            return json_decode($fila['Resultado'], true, 512, JSON_THROW_ON_ERROR) + ['reutilizada' => true];
        }

        $resultado = $operacion();
        $guardar = $conexion->prepare('UPDATE polish_intencion SET Resultado = ? WHERE Clave = ?');
        try {
            $guardar->execute([json_encode($resultado, JSON_THROW_ON_ERROR), $clave]);
            if ($guardar->affected_rows !== 1) {
                throw new RuntimeException('No se pudo guardar el resultado de la intención');
            }
        } finally {
            $guardar->close();
        }

        return $resultado + ['reutilizada' => false];
    }
}

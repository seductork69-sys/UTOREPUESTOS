<?php
declare(strict_types=1);

class Database
{
    public static function conectar(): mysqli
    {
        try {
            $config = require __DIR__ . '/../../config/database.php';
            foreach (['host', 'usuario', 'contrasena', 'base_datos', 'charset'] as $campo) {
                if (!is_string($config[$campo] ?? null) || trim($config[$campo]) === '') {
                    throw new UnexpectedValueException();
                }
            }
            if (strtolower(trim($config['usuario'])) === 'root' ||
                !is_int($config['puerto'] ?? null) || $config['puerto'] < 1 || $config['puerto'] > 65535 ||
                $config['charset'] !== 'utf8mb4') {
                throw new UnexpectedValueException();
            }

            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $conexion = new mysqli($config['host'], $config['usuario'], $config['contrasena'],
                $config['base_datos'], $config['puerto']);
            $conexion->set_charset($config['charset']);
            return $conexion;
        } catch (Throwable $error) {
            throw new RuntimeException('No se pudo establecer la conexión de Utorepuestos.');
        }
    }
}

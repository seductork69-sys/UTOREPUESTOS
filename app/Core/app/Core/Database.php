<?php

class Database
{
    public static function conectar(): mysqli
    {
        // Cargar la configuración.
        $config = require __DIR__
            . "/../../config/database.php";

        // Activar el manejo de errores mediante excepciones.
        mysqli_report(
            MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
        );

        // Crear la conexión con MariaDB.
        $conexion = new mysqli(
            $config["host"],
            $config["usuario"],
            $config["contrasena"],
            $config["base_datos"],
            $config["puerto"]
        );

        // Configurar la codificación de caracteres.
        $conexion->set_charset($config["charset"]);

        // Devolver la conexión.
        return $conexion;
    }
}
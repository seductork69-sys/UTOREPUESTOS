<?php
declare(strict_types=1);

// Crear database.local.php a partir de database.local.example.php en cada instalación.
$ruta = __DIR__ . '/database.local.php';
if (!is_file($ruta) || !is_readable($ruta)) {
    throw new RuntimeException('La conexión de la instalación no está configurada.');
}
return require $ruta;

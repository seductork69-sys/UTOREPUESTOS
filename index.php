<?php

header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

try {
    require_once __DIR__ . "/app/Core/Database.php";
    require_once __DIR__ . "/app/Core/Auth.php";

    $conexion = Database::conectar();
    try {
        $usuario = Auth::usuarioActual($conexion);
    } finally {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $conexion->close();
    }
} catch (Throwable $error) {
    error_log("Inicio: no fue posible verificar la sesión (" . get_class($error) . ")");
    http_response_code(500);
    exit("No fue posible verificar la sesión.");
}

if ($usuario === null) {
    header("Location: login.html");
    exit;
}

if (!Auth::rolPermitido($usuario["rol"])) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

$moduloActual = "inicio";
$administrador = $usuario["rol"] === "Administrador";
$nombre = htmlspecialchars($usuario["nombre"], ENT_QUOTES, "UTF-8");
$rol = htmlspecialchars($usuario["rol"], ENT_QUOTES, "UTF-8");
$modulos = [
    [
        "titulo" => "Inventario", "ruta" => "inventario.php", "icono" => "inventario",
        "descripcion" => $administrador
            ? "Gestiona productos, existencias, ubicaciones, lotes y movimientos de inventario."
            : "Consulta productos, existencias, lotes e historial. Registra entradas y salidas.",
        "accion" => "Consultar inventario"
    ],
    [
        "titulo" => "Proveedores", "ruta" => "proveedores.php", "icono" => "proveedores",
        "descripcion" => $administrador
            ? "Administra proveedores y sus asociaciones comerciales con productos."
            : "Consulta proveedores y sus asociaciones comerciales con productos.",
        "accion" => $administrador ? "Gestionar proveedores" : "Consultar proveedores"
    ],
    [
        "titulo" => "Compras", "ruta" => "compras.php", "icono" => "compras",
        "descripcion" => $administrador
            ? "Gestiona órdenes de compra, registra recepciones y consulta su historial."
            : "Consulta órdenes de compra, registra recepciones y revisa su historial.",
        "accion" => "Consultar órdenes de compra"
    ]
];
if ($administrador) {
    $modulos[] = [
        "titulo" => "Gestión de empleados", "ruta" => "empleados.php", "icono" => "empleados",
        "descripcion" => "Administra las cuentas, los roles y los permisos de acceso al sistema.",
        "accion" => "Gestionar empleados"
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inicio | Utorepuestos</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:wght@400;600;700&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="encabezado.css">
  <link rel="stylesheet" href="inicio-panel.css">
  <script src="inicio-panel.js" defer></script>
</head>
<body>
<a class="home-salto" href="#contenido-inicio">Ir al contenido</a>
<div class="sitio home-sitio">
  <?php require __DIR__ . "/app/Views/components/encabezado.php"; ?>

  <svg class="home-simbolos" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="home-icono-inventario" viewBox="0 0 24 24">
      <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5zM3 7.5l9 4.5 9-4.5M12 12v9M7.5 5.25l9 4.5"/>
    </symbol>
    <symbol id="home-icono-proveedores" viewBox="0 0 24 24">
      <path d="M3 5h12v12H3zM15 9h4l3 4v4h-7M15 13h7"/>
      <circle cx="7.5" cy="17.5" r="2.5"/><circle cx="18.5" cy="17.5" r="2.5"/>
    </symbol>
    <symbol id="home-icono-compras" viewBox="0 0 24 24">
      <path d="M9 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-3M9 12h6M9 16h6"/>
      <rect x="9" y="2" width="6" height="5" rx="1"/>
    </symbol>
    <symbol id="home-icono-empleados" viewBox="0 0 24 24">
      <circle cx="10" cy="8" r="3"/><path d="M3 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M16 5a3 3 0 0 1 0 6m3 3a5 5 0 0 1 3 5v2"/>
    </symbol>
    <symbol id="home-icono-flecha" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
  </svg>

  <main id="contenido-inicio" class="home-contenido" tabindex="-1">
    <section class="home-bienvenida" aria-labelledby="home-titulo">
      <div class="home-bienvenida-texto">
        <p class="home-rol"><span></span><?= $rol ?></p>
        <h1 id="home-titulo">Hola, <?= $nombre ?></h1>
        <p class="home-descripcion">Gestiona el almacén de repuestos desde un solo lugar. Consulta existencias, proveedores y compras.</p>
        <a class="home-principal" href="inventario.php">Consultar inventario
          <svg class="home-icono" aria-hidden="true"><use href="#home-icono-flecha"/></svg>
        </a>
      </div>
      <svg class="home-ilustracion" viewBox="0 0 450 320" fill="none" aria-hidden="true">
        <defs>
          <linearGradient id="home-metal" x1="76" y1="45" x2="358" y2="278" gradientUnits="userSpaceOnUse">
            <stop stop-color="#9eb5c9"/><stop offset=".49" stop-color="#4b708e"/><stop offset="1" stop-color="#274561"/>
          </linearGradient>
          <linearGradient id="home-arco" x1="108" y1="165" x2="304" y2="55" gradientUnits="userSpaceOnUse">
            <stop stop-color="#f26a21" stop-opacity=".18"/><stop offset="1" stop-color="#ff9a62"/>
          </linearGradient>
        </defs>
        <path d="M26 266h399M26 72h399M72 34v250m326-250v250" stroke="#9eb5c9" opacity=".23" stroke-dasharray="4 6"/>
        <circle cx="256" cy="154" r="124" stroke="#7695b0" opacity=".24"/>
        <circle cx="256" cy="154" r="106" fill="#192f46" stroke="url(#home-metal)" stroke-width="12"/>
        <circle cx="256" cy="154" r="91" stroke="#6c8aa5"/>
        <path d="M154 125a106 106 0 0 1 136-71" stroke="url(#home-arco)" stroke-width="4" stroke-linecap="round"/>
        <circle cx="256" cy="154" r="55" fill="#112236" stroke="url(#home-metal)" stroke-width="9"/>
        <circle cx="256" cy="154" r="43" stroke="#6c8aa5" stroke-dasharray="2 5"/>
        <g fill="#486985" stroke="#9eb5c9" stroke-width="1.5">
          <circle cx="256" cy="80" r="12"/><circle cx="308" cy="102" r="12"/>
          <circle cx="330" cy="154" r="12"/><circle cx="308" cy="206" r="12"/>
          <circle cx="256" cy="228" r="12"/><circle cx="204" cy="206" r="12"/>
          <circle cx="182" cy="154" r="12"/><circle cx="204" cy="102" r="12"/>
        </g>
        <circle cx="308" cy="102" r="12" fill="#f26a21" stroke="#ffad80" stroke-width="1.5"/>
        <path d="M44 109h60l29 24m223 67h37l26 24M67 235h54l34-27m207-96h47" stroke="#587a97" stroke-linecap="round"/>
        <circle cx="44" cy="109" r="3" fill="#f26a21"/><circle cx="419" cy="224" r="3" fill="#f26a21"/>
        <path d="M37 255h19m-9.5-9.5v19M391 57h14m-7-7v14" stroke="#f26a21" stroke-linecap="round"/>
      </svg>
    </section>

    <div class="home-panel">
      <section aria-labelledby="home-modulos">
        <h2 id="home-modulos">Módulos</h2>
        <div class="home-tarjetas">
          <?php foreach ($modulos as $modulo): ?>
            <a class="home-tarjeta home-tarjeta-<?= $modulo["icono"] ?>" href="<?= $modulo["ruta"] ?>">
              <span class="home-tarjeta-icono" aria-hidden="true">
                <svg class="home-icono"><use href="#home-icono-<?= $modulo["icono"] ?>"/></svg>
              </span>
              <h3><?= $modulo["titulo"] ?></h3>
              <p><?= $modulo["descripcion"] ?></p>
              <svg class="home-icono home-tarjeta-flecha" aria-hidden="true"><use href="#home-icono-flecha"/></svg>
            </a>
          <?php endforeach; ?>
        </div>
      </section>

      <aside class="home-acciones" aria-labelledby="home-acciones">
        <h2 id="home-acciones">Acciones rápidas</h2>
        <ul>
          <?php foreach ($modulos as $modulo): ?>
            <li>
              <a href="<?= $modulo["ruta"] ?>">
                <svg class="home-icono home-accion-icono" aria-hidden="true"><use href="#home-icono-<?= $modulo["icono"] ?>"/></svg>
                <span><?= $modulo["accion"] ?></span>
                <svg class="home-icono home-accion-flecha" aria-hidden="true"><use href="#home-icono-flecha"/></svg>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </aside>
    </div>
  </main>

  <footer class="home-pie">
    <strong>Utorepuestos</strong>
    <span>Sistema de gestión de almacén</span>
  </footer>
</div>
</body>
</html>

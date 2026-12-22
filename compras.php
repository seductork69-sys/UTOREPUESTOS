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
    error_log("Compras: error al verificar la sesión (" . get_class($error) . ")");
    http_response_code(500);
    exit("No fue posible verificar la sesión.");
}

if ($usuario === null) {
    header("Location: login.html");
    exit;
}

if (!in_array($usuario["rol"], ["Administrador", "Almacenista"], true)) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

$esAdministrador = $usuario["rol"] === "Administrador";
$moduloActual = "compras";
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Utorepuestos | Compras</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="inicio_tienda.css">
  <link rel="stylesheet" href="inventario.css">
  <link rel="stylesheet" href="encabezado.css">
  <link rel="stylesheet" href="compras.css">
  <script type="module" src="compras.js?v=polish-001-k"></script>
  <link rel="stylesheet" href="intentos-operaciones.css?v=polish-001-k">
</head>
<body>
<div class="sitio">
  <?php require __DIR__ . "/app/Views/components/encabezado.php"; ?>

  <main class="contenido compras" aria-labelledby="compras-titulo"
        data-empleado="<?= (int) $usuario["id"] ?>"
        data-administrador="<?= $esAdministrador ? "1" : "0" ?>">
    <header class="titulo-pagina compras-titulo">
      <div>
        <h1 id="compras-titulo">Compras</h1>
        <p>Consulta órdenes de compra y sus recepciones.</p>
      </div>
      <?php if ($esAdministrador): ?>
        <button id="compras-nueva" class="btn btn-agregar" type="button" disabled>
          <i class="fa-solid fa-plus" aria-hidden="true"></i>
          Nueva orden
        </button>
      <?php endif; ?>
    </header>

    <p id="compras-estado" class="compras-mensaje" role="status">
      Cargando órdenes…
    </p>
    <div id="compras-reconciliacion" class="compras-reconciliacion"></div>
    <div id="compras-intentos" class="compras-reconciliacion"></div>

    <section id="compras-vista-listado" aria-label="Consulta de órdenes">
    <section class="resumen compras-resumen" aria-label="Indicadores de compras">
      <dl class="tarjeta">
        <dt>Órdenes que coinciden</dt>
        <dd><strong id="compras-total">Sin consultar</strong></dd>
      </dl>
      <dl class="tarjeta">
        <dt>Registros visibles</dt>
        <dd><strong id="compras-visibles">Sin consultar</strong></dd>
      </dl>
      <dl class="tarjeta">
        <dt>Página actual / total de páginas</dt>
        <dd><strong id="compras-paginas">Sin consultar</strong></dd>
      </dl>
    </section>

    <section class="herramientas compras-filtros" aria-label="Filtros de órdenes" aria-describedby="compras-estado">
      <div class="compras-campo">
        <label for="compras-proveedor">Proveedor</label>
        <select id="compras-proveedor" disabled>
          <option value="">Todos</option>
        </select>
      </div>
      <div class="compras-campo">
        <label for="compras-filtro-estado">Estado</label>
        <select id="compras-filtro-estado" disabled>
          <option value="">Todos</option>
          <option value="PENDIENTE">PENDIENTE</option>
          <option value="CONFIRMADA">CONFIRMADA</option>
          <option value="PARCIAL">PARCIAL</option>
          <option value="RECIBIDA">RECIBIDA</option>
          <option value="CANCELADA">CANCELADA</option>
        </select>
      </div>
      <div class="compras-campo">
        <label for="compras-por-pagina">Por página</label>
        <select id="compras-por-pagina" disabled>
          <option value="10">10</option>
          <option value="25" selected>25</option>
          <option value="50">50</option>
          <option value="100">100</option>
        </select>
      </div>
      <div class="compras-controles">
        <button id="compras-restablecer" class="btn compras-secundario" type="button">Restablecer filtros</button>
        <button id="compras-actualizar" class="btn compras-secundario" type="button">Actualizar</button>
      </div>
    </section>
    <p id="compras-filtros-aviso" role="status"></p>

    <section class="compras-listado" aria-labelledby="compras-listado-titulo">
      <h2 id="compras-listado-titulo">Órdenes de compra</h2>
      <div class="envoltorio" role="region" aria-label="Tabla desplazable de órdenes" tabindex="0">
        <table class="tabla-inv" aria-labelledby="compras-listado-titulo">
          <thead>
            <tr>
              <th scope="col">Orden</th>
              <th scope="col">Proveedor</th>
              <th scope="col">Fecha</th>
              <th scope="col">Estado</th>
              <th scope="col">Creador</th>
              <th scope="col">Líneas</th>
              <th scope="col">Total</th>
              <th scope="col">Acciones</th>
            </tr>
          </thead>
          <tbody id="compras-filas">
            <tr>
              <td colspan="8">Órdenes sin consultar.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <nav class="compras-paginacion" aria-label="Paginación de órdenes" aria-describedby="compras-estado">
        <button id="compras-anterior" class="btn compras-secundario" type="button" disabled>Anterior</button>
        <span id="compras-pagina">Página sin consultar</span>
        <button id="compras-siguiente" class="btn compras-secundario" type="button" disabled>Siguiente</button>
      </nav>
    </section>

    </section>

    <section id="compras-detalle" aria-labelledby="compras-detalle-titulo" hidden>
      <div class="compras-controles">
        <button id="compras-volver" class="btn compras-secundario" type="button">Volver al listado</button>
        <button id="compras-refrescar-detalle" class="btn compras-secundario" type="button">Actualizar orden</button>
      </div>
      <h2 id="compras-detalle-titulo" tabindex="-1">Detalle de orden</h2>
      <div id="compras-detalle-contenido"></div>
    </section>

    <dialog id="compras-dialogo" aria-labelledby="compras-dialogo-titulo">
      <form id="compras-formulario">
        <h2 id="compras-dialogo-titulo">Gestionar orden</h2>
        <div id="compras-dialogo-campos"></div>
        <p id="compras-dialogo-error" role="alert"></p>
        <div class="compras-controles">
          <button class="btn compras-secundario" id="compras-dialogo-cerrar" type="button">Volver</button>
          <button class="btn btn-agregar" id="compras-dialogo-guardar" type="submit">Guardar</button>
        </div>
      </form>
    </dialog>
  </main>
</div>
</body>
</html>

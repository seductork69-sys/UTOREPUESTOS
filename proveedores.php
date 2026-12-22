<?php

require_once __DIR__ . "/app/Core/Database.php";
require_once __DIR__ . "/app/Core/Auth.php";

header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

$conexion = Database::conectar();

$usuario = Auth::usuarioActual($conexion);

if ($usuario === null) {

    header("Location: login.html");
    exit;
}

if (!in_array(
    $usuario["rol"],
    ["Administrador", "Almacenista"],
    true
)) {

    http_response_code(403);
    exit("Acceso no autorizado");
}

$esAdministrador = $usuario["rol"] === "Administrador";

session_write_close();

$conexion->close();

?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Utorepuestos | Proveedores</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="inicio_tienda.css">
  <link rel="stylesheet" href="inventario.css">
  <link rel="stylesheet" href="proveedores.css">
  <link rel="stylesheet" href="encabezado.css">
  <script src="validaciones-contacto.js?v=fix-sem-001" defer></script>
  <script src="proveedores.js?v=fix-sem-001" defer></script>
  <script src="proveedores-asociaciones.js" defer></script>
</head>
<body>
<div class="sitio">

  <!-- ===== ENCABEZADO  ===== -->
  <?php

$moduloActual = "proveedores";

require __DIR__ . "/app/Views/components/encabezado.php";

?>

  <main class="contenido">
    <div class="inventario">

      <!-- ===== TÍTULO ===== -->
      <div class="titulo-pagina">
        <h1>Proveedores</h1>
        <p><?= $esAdministrador
            ? "Gestiona proveedores y sus asociaciones con productos."
            : "Consulta proveedores y sus asociaciones con productos." ?></p>
      </div>

      <!-- ===== BARRA DE HERRAMIENTAS ===== -->

<form class="herramientas" role="search"
      onsubmit="return false">

    <label class="campo-buscar">

        <i class="fa-solid fa-magnifying-glass"></i>

        <input
            type="search"
            id="buscar-proveedor"
            placeholder="Buscar proveedor o NIT"
            aria-label="Buscar proveedores"
        >

    </label>

    <select
        id="filtro-estado"
        aria-label="Filtrar por estado"
    >
        <option value="">Todos los estados</option>
        <option value="Activo">Activo</option>
        <option value="Inactivo">Inactivo</option>
    </select>

    <?php if ($esAdministrador): ?>

        <button
            type="button"
            id="nuevo-proveedor"
            class="btn btn-agregar"
            disabled
        >
            <i class="fa-solid fa-plus"></i>
            Nuevo proveedor
        </button>

    <?php endif; ?>

    <div class="config">

        <input
            type="checkbox"
            id="abrir-config"
            class="oculto"
        >

        <label
            for="abrir-config"
            class="btn-config"
            title="Personalizar vista"
            aria-label="Personalizar vista"
        >
            <i class="fa-solid fa-gear"></i>
        </label>

        <div class="panel-config">

            <h2>Personalizar vista</h2>

            <label>
                <input
                    type="checkbox"
                    id="ver-resumen"
                    checked
                >
                Mostrar tarjetas de resumen
            </label>

            <fieldset>

                <legend>Tamaño de la tabla</legend>

                <label>
                    <input
                        type="radio"
                        name="tam"
                        id="tam-compacto"
                    >
                    Compacta
                </label>

                <label>
                    <input
                        type="radio"
                        name="tam"
                        id="tam-normal"
                        checked
                    >
                    Normal
                </label>

                <label>
                    <input
                        type="radio"
                        name="tam"
                        id="tam-grande"
                    >
                    Grande
                </label>

            </fieldset>

        </div>

    </div>


</form>

     <!-- ===== TARJETAS DE RESUMEN ===== -->

<section
    class="resumen"
    aria-label="Resumen de proveedores"
>

    <article class="tarjeta t-total">

        <div class="icono">
            <i class="fa-solid fa-truck-field"></i>
        </div>

        <span>Total proveedores</span>

        <strong id="total-proveedores">—</strong>

    </article>

    <article class="tarjeta t-stock">

        <div class="icono">
            <i class="fa-solid fa-check"></i>
        </div>

        <span>Proveedores activos</span>

        <strong id="proveedores-activos">—</strong>

    </article>

    <article class="tarjeta t-inactivo">

        <div class="icono">
            <i class="fa-solid fa-ban"></i>
        </div>

        <span>Proveedores inactivos</span>

        <strong id="proveedores-inactivos">—</strong>

    </article>

</section>

<p
    id="mensaje-proveedores"
    role="status"
    aria-live="polite"
></p>

    <!-- ===== TABLA ===== -->

<section class="panel-tabla">

    <div class="envoltorio">

        <table class="tabla-inv tabla-proveedores">

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Proveedor</th>
                    <th>NIT</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Estado</th>

                      <th>Acciones</th>

                </tr>

            </thead>

            <tbody id="tabla-proveedores">

                <tr>

                    <td colspan="7">

                        Pendiente de cargar proveedores

                    </td>

                </tr>

            </tbody>

        </table>

    </div>

    <p id="contador-proveedores" class="resumen-listado">Cargando proveedores…</p>

</section>
      

    </div>
  </main>

  <!-- ===== PIE DE PÁGINA ===== -->
  <footer class="pie pie-operativo">
    <strong class="marca">Utorepuestos</strong>
    <p class="info">© 2026 Utorepuestos. Todos los derechos reservados.</p>
  </footer>

</div>

   <?php if ($esAdministrador): ?>

<dialog id="dialogo-proveedor">

    <form id="formulario-proveedor">

        <h2 id="titulo-formulario-proveedor">
            Nuevo proveedor
        </h2>

        <p class="descripcion-formulario">
            Complete la información comercial del proveedor.
        </p>

        <input type="hidden" name="id">

        <label>
            Nombre del proveedor *

            <input
                type="text"
                name="nombre"
                maxlength="100"
                required
            >
        </label>

        <label>
            NIT y dígito de verificación *

            <input
                type="text"
                name="nit"
                maxlength="28"
                aria-describedby="ayuda-nit-proveedor"
                required
            >
            <small id="ayuda-nit-proveedor">Separe el NIT del dígito de verificación con un guion.</small>
        </label>

        <label>
            Teléfono

            <input
                type="tel"
                name="telefono"
                maxlength="24"
                autocomplete="tel"
                aria-describedby="ayuda-telefono-proveedor"
            >
            <small id="ayuda-telefono-proveedor">Celular o fijo colombiano de 10 dígitos. +57 opcional, sin extensión.</small>
        </label>

        <label>
            Correo electrónico

            <input
                type="email"
                name="correo"
                maxlength="100"
            >
        </label>

        <p class="campos-obligatorios">
            * Campos obligatorios
        </p>

        <p
            id="error-formulario-proveedor"
            role="alert"
        ></p>

        <div class="acciones-formulario">

            <button
                type="button"
                id="cancelar-proveedor"
                class="btn cancelar-proveedor"
            >
                Cancelar
            </button>

            <button
                type="submit"
                class="btn btn-agregar"
            >
                Guardar proveedor
            </button>

        </div>

    </form>

</dialog>

<?php endif; ?>

<!-- PROV-004: PRODUCTOS ASOCIADOS -->

<dialog
    id="dialogo-asociaciones"
    aria-labelledby="titulo-asociaciones"
>

    <header class="cabecera-asociaciones">

        <h2 id="titulo-asociaciones">
            Productos asociados
        </h2>

        <p id="nombre-proveedor-asociaciones"></p>

        <p id="estado-proveedor-asociaciones"></p>

    </header>

    <p
        id="mensaje-asociaciones"
        role="status"
        aria-live="polite"
    ></p>

    <div class="envoltorio-asociaciones">

        <table class="tabla-asociaciones">

            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Precio de referencia</th>
                    <th>Entrega (días)</th>
                    <th>Estado del producto</th>
                    <th>Estado de la asociación</th>
                </tr>
            </thead>

            <tbody id="tabla-asociaciones"></tbody>

        </table>

    </div>

    <p id="contador-asociaciones"></p>

    <div class="acciones-formulario">

        <button
            type="button"
            id="cerrar-asociaciones"
            class="btn cancelar-proveedor"
        >
            Cerrar
        </button>

    </div>

</dialog>

</body>
</html>

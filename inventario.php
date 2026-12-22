
<?php

require_once __DIR__ . "/app/Core/Database.php";
require_once __DIR__ . "/app/Core/Auth.php";

header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

try {

    $conexion = Database::conectar();

    $usuario = Auth::usuarioActual($conexion);

    if ($usuario === null) {

        header("Location: login.html");

        exit;
    }

    session_write_close();

    $conexion->close();

} catch (Throwable $error) {

    error_log($error->getMessage());

    http_response_code(500);

    exit("No fue posible verificar la sesion.");
}

?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Utorepuestos | Inventario</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="inicio_tienda.css">
  <link rel="stylesheet" href="inventario.css?v=clean001">
  <link rel="stylesheet" href="encabezado.css">
<script type="module" src="inventario.js?v=polish-001-k"></script>
  <link rel="stylesheet" href="intentos-operaciones.css?v=polish-001-k">
</head>
<body data-empleado="<?= (int) $usuario["id"] ?>" data-rol="<?= htmlspecialchars(
    $usuario["rol"],
    ENT_QUOTES,
    "UTF-8"
) ?>">
<div class="sitio">

  <!-- ===== ENCABEZADO  ===== -->
 <?php

$moduloActual = "inventario";

require __DIR__ . "/app/Views/components/encabezado.php";

?>

  <!--creacion del cuadro de dialogo para ingresar repuestos-->
  <dialog  id="dialogo-producto"  aria-labelledby="titulo-dialogo">

    <div class="producto-dialogo-cabecera">

        <div class="producto-dialogo-icono">
            <i class="fa-solid fa-box"></i>
        </div>

        <div>
            <h2 id="titulo-dialogo">
                Agregar Producto
            </h2>

            <p>
                Completa la información del repuesto.
            </p>
        </div>

    </div>

    <form id="formulario-producto">

        <div class="producto-formulario-grid">

            <div class="producto-campo">
                <label for="codigo-producto">
                    Código del repuesto *
                </label>

                <input
                    id="codigo-producto"
                    name="codigo"
                    maxlength="20"
                    placeholder="Ej. REP-001"
                    required
                >
            </div>

            <div class="producto-campo">
                <label for="referencia-producto">
                    Referencia
                </label>

                <input
                    id="referencia-producto"
                    name="referencia"
                    maxlength="50"
                    placeholder="Ej. FF-001"
                >
            </div>

            <div class="producto-campo campo-completo">
                <label for="nombre-producto">
                    Nombre del producto *
                </label>

                <input
                    id="nombre-producto"
                    name="nombre"
                    maxlength="100"
                    placeholder="Nombre del repuesto"
                    required
                >
            </div>

            <div class="producto-campo campo-completo">
                <label for="marca-producto">
                    Marca
                </label>

                <input
                    id="marca-producto"
                    name="marca"
                    maxlength="50"
                    placeholder="Marca del fabricante"
                >
            </div>

            <div class="producto-campo">
                <label for="precio-producto">
                    Precio de venta (COP) *
                </label>

                <input
                    id="precio-producto"
                    name="precio"
                    type="number"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    placeholder="0.00"
                    required
                >
            </div>

            <div class="producto-campo">
                <label for="estado-producto">
                    Estado comercial *
                </label>

                <select
                    id="estado-producto"
                    name="estado"
                    required
                >
                    <option value="Activo">
                        Activo
                    </option>

                    <option value="Inactivo">
                        Inactivo
                    </option>
                </select>
            </div>

        </div>

        <p class="producto-formulario-ayuda">
            * Campos obligatorios
        </p>

        <div class="producto-dialogo-acciones">

            <button
                type="submit"
                formmethod="dialog"
                formnovalidate
                class="btn-cancelar-formulario"
            >
                Cancelar
            </button>

            <button
                id="boton-guardar"
                type="submit"
                class="btn-guardar-formulario"
            >
                Guardar
            </button>

        </div>

    </form>
    <div
        id="notificaciones-dialogo"
            class="notificaciones"
          aria-live="polite"
      ></div>

</dialog>

<dialog
    id="dialogo-inventario"
    aria-labelledby="titulo-inventario"
>

    <div class="producto-dialogo-cabecera">

        <div class="producto-dialogo-icono">
            <i class="fa-solid fa-warehouse"></i>
        </div>

        <div>
            <h2 id="titulo-inventario">
                Configurar inventario
            </h2>

            <p>
                Define el stock mínimo y la ubicación.
            </p>
        </div>

    </div>

    <form id="formulario-inventario">

        <div class="producto-formulario-grid">

            <div class="producto-campo campo-completo">

                <label for="inventario-producto">
                    Producto
                </label>

                <input
                    id="inventario-producto"
                    readonly
                >

            </div>

            <div class="producto-campo">

                <label for="inventario-stock-minimo">
                    Stock mínimo *
                </label>

                <input
                    id="inventario-stock-minimo"
                    name="stock_minimo"
                    type="number"
                    min="0"
                    max="2147483647"
                    step="1"
                    required
                >

            </div>

            <div class="producto-campo">

                <label for="inventario-ubicacion">
                    Ubicación
                </label>

                <input
                    id="inventario-ubicacion"
                    name="ubicacion"
                    maxlength="50"
                    placeholder="Ej. Estante A-01"
                >

            </div>

        </div>

        <p class="producto-formulario-ayuda">
            Configurar el inventario no modifica
            las existencias físicas del producto.
        </p>

        <div class="producto-dialogo-acciones">

            <button
                type="submit"
                formmethod="dialog"
                formnovalidate
                class="btn-cancelar-formulario"
            >
                Cancelar
            </button>

            <button
                id="guardar-inventario"
                type="submit"
                class="btn-guardar-formulario"
            >
                Guardar configuración
            </button>

        </div>

    </form>

    <div
        id="notificaciones-inventario"
        class="notificaciones"
        aria-live="polite"
    ></div>

</dialog>

  <!-- INV-005G: Formulario de entradas de mercancia -->

<dialog
    id="dialogo-entrada"
    aria-labelledby="titulo-entrada"
>

    <div class="producto-dialogo-cabecera">

        <div class="producto-dialogo-icono">
            <i class="fa-solid fa-boxes-stacked"></i>
        </div>

        <div>
            <h2 id="titulo-entrada">
                Registrar entrada de mercancía
            </h2>

            <p>
                Registra nuevas existencias del producto.
            </p>
        </div>

    </div>

    <form id="formulario-entrada">

        <div class="producto-formulario-grid">

            <div class="producto-campo campo-completo">

                <label for="entrada-producto">
                    Producto
                </label>

                <input id="entrada-producto" readonly>

            </div>

            <div class="producto-campo">

                <label for="entrada-stock-actual">
                    Stock actual
                </label>

                <input id="entrada-stock-actual" readonly>

            </div>

            <div class="producto-campo">

                <label for="entrada-ubicacion">
                    Ubicación
                </label>

                <input id="entrada-ubicacion" readonly>

            </div>

            <div class="producto-campo">

                <label for="entrada-cantidad">
                    Cantidad recibida *
                </label>

                <input
                    id="entrada-cantidad"
                    name="cantidad"
                    type="number"
                    min="1"
                    max="2147483647"
                    step="1"
                    required
                >

            </div>

            <div class="producto-campo">

                <label for="entrada-costo">
                    Costo unitario (COP) *
                </label>

                <input
                    id="entrada-costo"
                    name="costo_unitario"
                    type="number"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    placeholder="0.00"
                    required
                >

            </div>

            <div class="producto-campo campo-completo">

                <label for="entrada-fecha">
                    Fecha de recepción *
                </label>

                <input
                    id="entrada-fecha"
                    name="fecha_recepcion"
                    type="date"
                    min="1000-01-01"
                    required
                >

            </div>

            <div class="producto-campo campo-completo">

                <label for="entrada-motivo">
                    Motivo de la entrada *
                </label>

                <textarea
                    id="entrada-motivo"
                    name="motivo"
                    maxlength="255"
                    rows="3"
                    placeholder="Describe el motivo de la entrada"
                    required
                ></textarea>

            </div>

        </div>

        <div class="entrada-resumen">

            <div>
                <span>Valor total del lote</span>
                <strong id="entrada-valor-total">$0</strong>
            </div>

            <div>
                <span>Stock proyectado</span>
                <strong id="entrada-stock-proyectado">0</strong>
            </div>

        </div>

        <p class="producto-formulario-ayuda">
            * Campos obligatorios.
            La entrada aumentará las existencias del producto.
        </p>

        <div class="producto-dialogo-acciones">

            <button
                id="cancelar-entrada"
                type="button"
                class="btn-cancelar-formulario"
            >
                Cancelar
            </button>

            <button
                id="guardar-entrada"
                type="submit"
                class="btn-guardar-formulario"
            >
                Registrar entrada
            </button>

        </div>

    </form>

    <div
        id="notificaciones-entrada"
        class="notificaciones"
        aria-live="polite"
    ></div>

</dialog>

<!-- INV-006C: Formulario de salidas -->

<dialog id="dialogo-salida"
        aria-labelledby="titulo-salida">

    <form id="formulario-salida">

        <div class="producto-dialogo-cabecera">

            <div class="salida-icono">
                <i class="fa-solid fa-box"></i>
            </div>

            <div>

                <h2 id="titulo-salida">
                    Registrar salida de mercancía
                </h2>

                <p>
                    Retira existencias del producto seleccionado.
                </p>

            </div>

        </div>

        <div class="producto-formulario-grid">

            <div class="producto-campo campo-completo">

                <label for="salida-producto">
                    Producto
                </label>

                <input
                    id="salida-producto"
                    type="text"
                    readonly
                >

            </div>

            <div class="producto-campo">

                <label for="salida-stock-actual">
                    Stock actual
                </label>

                <input
                    id="salida-stock-actual"
                    type="text"
                    readonly
                >

            </div>

            <div class="producto-campo">

                <label for="salida-ubicacion">
                    Ubicación
                </label>

                <input
                    id="salida-ubicacion"
                    type="text"
                    readonly
                >

            </div>

            <div class="producto-campo campo-completo">

                <label for="salida-cantidad">
                    Cantidad a retirar *
                </label>

                <input
                    id="salida-cantidad"
                    name="cantidad"
                    type="number"
                    min="1"
                    max="2147483647"
                    step="1"
                    required
                >

            </div>

            <div class="producto-campo campo-completo">

                <label for="salida-motivo">
                    Motivo de la salida *
                </label>

                <textarea
                    id="salida-motivo"
                    name="motivo"
                    maxlength="255"
                    rows="3"
                    placeholder="Describe el motivo de la salida"
                    required
                ></textarea>

            </div>

        </div>

        <div class="salida-resumen">

            <div>
                <span>Unidades a retirar</span>
                <strong id="salida-unidades">0</strong>
            </div>

            <div>
                <span>Stock proyectado</span>
                <strong id="salida-stock-proyectado">0</strong>
            </div>

        </div>

        <p class="producto-formulario-ayuda">
            * Campos obligatorios.
            Las existencias se descontarán mediante FIFO.
        </p>

        <div class="producto-dialogo-acciones">

            <button
                id="cancelar-salida"
                type="button"
                class="btn-cancelar-formulario"
            >
                Cancelar
            </button>

            <button
                id="guardar-salida"
                type="submit"
                class="btn-guardar-formulario btn-guardar-salida"
            >
                Registrar salida
            </button>

        </div>

    </form>

    <div
        id="notificaciones-salida"
        class="notificaciones"
        aria-live="polite"
    ></div>

</dialog>


  <main class="contenido">
    <div id="intentos-inventario" class="compras-reconciliacion"></div>
    <div class="inventario">

      <!-- ===== TÍTULO ===== -->
      <div class="titulo-pagina">
        <h1>Inventario</h1>
        <p>Gestiona tus repuestos, stock y precios</p>
      </div>

      <!-- ===== BARRA DE HERRAMIENTAS ===== -->
      <form class="herramientas herramientas-inventario" role="search" onsubmit="return false">
        <label class="campo-buscar">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input id="buscador-inventario" name="busqueda"  type="search"  placeholder="Busca por nombre, código o referencia"  aria-label="Buscar en inventario">
        </label>

        <select id="filtro-marca" aria-label="Marca">
          <option value="">Todas las marcas</option>
        </select>
       <select id="filtro-estado" aria-label="Estado">
        <option value="">Todos los estados</option>
        <option value="activo">Activo</option>
       <option value="inactivo">Inactivo</option>
      </select>

       <button
    type="button"
    class="btn btn-agregar"
    <?php if ($usuario["rol"] !== "Administrador"): ?>
        hidden disabled
    <?php endif; ?>
>
    <i class="fa-solid fa-plus"></i>
    Agregar producto
</button>

      <div class="config">
  <input type="checkbox" id="abrir-config" class="oculto">
  <label for="abrir-config" class="btn-config" title="Personalizar vista" aria-label="Personalizar vista">
    <i class="fa-solid fa-gear"></i>
  </label>

  <div class="panel-config">
    <h2>Personalizar vista</h2>

    <label><input type="checkbox" id="ver-resumen" checked> Mostrar tarjetas de resumen</label>

    <fieldset>
      <legend>Tamaño de la tabla</legend>
      <label><input type="radio" name="tam" id="tam-compacto"> Compacta</label>
      <label><input type="radio" name="tam" id="tam-normal" checked> Normal</label>
      <label><input type="radio" name="tam" id="tam-grande"> Grande</label>
    </fieldset>
  </div>
</div>
      </form>

      <!-- ===== TARJETAS DE RESUMEN ===== -->
      <section class="resumen" aria-label="Resumen del inventario">
        <article class="tarjeta t-total">
          <div class="icono"><i class="fa-solid fa-cube"></i></div>
          <span>Total productos</span>
          <strong id="total-productos">—</strong>
        </article>
        <article class="tarjeta t-stock">
          <div class="icono"><i class="fa-solid fa-check"></i></div>
          <span>En stock</span>
          <strong id="total-en-stock">—</strong>
        </article>
        <article class="tarjeta t-poco">
          <div class="icono"><i class="fa-solid fa-triangle-exclamation"></i></div>
          <span>Poco stock</span>
          <strong id="total-poco-stock">—</strong>
        </article>
        <article class="tarjeta t-agotado">
          <div class="icono"><i class="fa-solid fa-circle-exclamation"></i></div>
          <span>Agotados</span>
          <strong id="total-agotados">—</strong>
        </article>
      </section>
      
      <p id="resumen-inventarios" class="resumen-inventarios"
    aria-live="polite"></p>
      <!-- ===== TABLA ===== -->
      <section class="panel-tabla">
        <div class="envoltorio">
          <table class="tabla-inv">
            <thead>
              <tr>
                <th>Código</th><th>Producto</th><th>Marca</th><th>Referencia</th>
                <th>Precio</th><th>Estado</th><th>Stock Actual</th><th>Stock Minimo</th>
                <th>Ubicacion</th><th>Existencias</th><th>Acciones</th>
              </tr>
            </thead>
           <tbody id="tabla-productos">
          </tbody>
          </table>
        </div>

        <p id="contador-Productos" class="resumen-listado" role="status">Cargando inventario…</p>
      </section>

    </div>
  </main>

  <!-- ===== PIE DE PÁGINA  ===== -->
  <footer class="pie pie-operativo">
    <strong class="marca">Utorepuestos</strong>
    <p class="info">© 2026 Utorepuestos. Todos los derechos reservados.</p>
  </footer>

</div>
<div
    id="notificaciones"
    class="notificaciones"
    aria-live="polite"
></div>

<dialog id="dialogo-historial" class="dialogo-historial">

    <div class="historial-contenedor">

        <header class="historial-encabezado">

            <i class="fa-solid fa-clock-rotate-left"></i>

            <div>
                <h2>Historial de movimientos</h2>
                <p id="historial-producto">
                    Producto seleccionado
                </p>
            </div>

        </header>

        <div class="historial-resumen">

            <div class="historial-tarjeta historial-entradas">
                <span>Unidades recibidas</span>
                <strong id="historial-total-entradas">0</strong>
            </div>

            <div class="historial-tarjeta historial-salidas">
                <span>Unidades retiradas</span>
                <strong id="historial-total-salidas">0</strong>
            </div>

            <div class="historial-tarjeta historial-stock">
                <span>Stock actual</span>
                <strong id="historial-stock-actual">0</strong>
            </div>

        </div>

        <div class="historial-filtros">

            <input
                type="search"
                id="historial-buscar"
                placeholder="Buscar por motivo, lote o responsable"
            >

            <select id="historial-filtro-tipo">

                <option value="TODOS">
                    Todos los movimientos
                </option>

                <option value="ENTRADA">
                    Entradas
                </option>

                <option value="SALIDA">
                    Salidas
                </option>

            </select>

        </div>

        <p id="historial-mensaje" role="status">
            Selecciona un producto para consultar su historial.
        </p>

        <div class="historial-tabla-contenedor">

            <table class="historial-tabla">

                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Lote</th>
                        <th>Cantidad</th>
                        <th>Responsable</th>
                        <th>Motivo</th>
                        <th>Origen</th>
                    </tr>
                </thead>

                <tbody id="historial-cuerpo">
                </tbody>

            </table>

        </div>

        <footer class="historial-pie">

            <span id="historial-contador">
                0 movimientos
            </span>

            <button
                type="button"
                id="cerrar-historial"
                class="historial-boton-cerrar"
            >
                Cerrar
            </button>

        </footer>

    </div>

</dialog>

<!-- =========================================
     INV-008 - LOTES Y VALORACION
========================================== -->

<dialog
    id="dialogo-lotes"
    class="dialogo-lotes"
    aria-labelledby="lotes-titulo"
>

    <div class="historial-contenedor">

        <header class="historial-encabezado">

            <i class="fa-solid fa-boxes-stacked"></i>

            <div>

                <h2 id="lotes-titulo">
                    Lotes y valoración
                </h2>

                <p id="lotes-producto">
                    Producto seleccionado
                </p>

            </div>

        </header>

        <!-- Indicadores de lotes -->

        <div class="historial-resumen">

            <div class="historial-tarjeta historial-stock">

                <span>Total de lotes</span>

                <strong id="lotes-total">0</strong>

            </div>

            <div class="historial-tarjeta historial-entradas">

                <span>Lotes disponibles</span>

                <strong id="lotes-disponibles">0</strong>

            </div>

            <div class="historial-tarjeta historial-salidas">

                <span>Lotes agotados</span>

                <strong id="lotes-agotados">0</strong>

            </div>

        </div>

        <!-- Valoracion monetaria -->

        <div class="lotes-valoracion">

            <div class="lotes-tarjeta-valor">

                <span>Valor inicial al costo</span>

                <strong id="lotes-valor-inicial">
                    $ 0,00
                </strong>

                <small>
                    <span id="lotes-unidades-iniciales">0</span>
                    unidades iniciales
                </small>

            </div>

            <div class="lotes-tarjeta-valor lotes-valor-actual">

                <span>Valor actual al costo</span>

                <strong id="lotes-valor-actual">
                    $ 0,00
                </strong>

                <small>
                    <span id="lotes-unidades-disponibles">0</span>
                    unidades disponibles
                </small>

            </div>

        </div>

        <!-- Filtros -->

        <div class="historial-filtros">

            <input
                type="search"
                id="lotes-buscar"
                placeholder="Buscar por lote, fecha, origen o estado"
                aria-label="Buscar lotes"
            >

            <select
                id="lotes-filtro-estado"
                aria-label="Filtrar por estado del lote"
            >

                <option value="TODOS">
                    Todos los lotes
                </option>

                <option value="DISPONIBLE">
                    Disponibles
                </option>

                <option value="AGOTADO">
                    Agotados
                </option>

            </select>

        </div>

        <p id="lotes-mensaje" role="status">

            Selecciona un producto para consultar sus lotes.

        </p>

        <!-- Tabla de lotes -->

        <div class="historial-tabla-contenedor">

            <table class="historial-tabla">

                <thead>

                    <tr>

                        <th>Lote</th>

                        <th>Recepción</th>

                        <th>Cantidad inicial</th>

                        <th>Stock actual</th>

                        <th>Costo unitario</th>

                        <th>Valor actual</th>

                        <th>Estado</th>

                        <th>Origen</th>

                    </tr>

                </thead>

                <tbody id="lotes-cuerpo">

                </tbody>

            </table>

        </div>

        <!-- Pie del dialogo -->

        <footer class="historial-pie">

            <span id="lotes-contador">

                0 lotes

            </span>

            <button
                type="button"
                id="cerrar-lotes"
                class="historial-boton-cerrar"
            >

                Cerrar

            </button>

        </footer>

    </div>

</dialog>

</body>
</html>

<?php

require_once __DIR__ . "/app/Core/Database.php";
require_once __DIR__ . "/app/Core/Auth.php";

header("Cache-Control: no-store");

$conexion = Database::conectar();

$usuario = Auth::usuarioActual($conexion);

if ($usuario === null) {
    header("Location: login.html");
    exit;
}

if ($usuario["rol"] !== "Administrador") {
    http_response_code(403);
    exit("Acceso no autorizado");
}

session_write_close();

$conexion->close();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Utorepuestos | Empleados</title>

    <link rel="stylesheet" href="empleados.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="encabezado.css">

    <script src="validaciones-contacto.js?v=fix-sem-001" defer></script>
    <script src="empleados.js?v=fix-sem-001" defer></script>
</head>

<body>

<div class="sitio">

   <?php

$moduloActual = "empleados";

require __DIR__ . "/app/Views/components/encabezado.php";

?>

    <main>

        <div class="titulo">
            <h1>GESTIÓN DE EMPLEADOS</h1>
            <p>Administra empleados, roles y accesos al sistema</p>
        </div>

        <section class="herramientas">

            <input
                type="search"
                id="buscar-empleado"
                placeholder="Buscar nombre, documento o correo"
                aria-label="Buscar empleado"
            >

            <select id="filtro-rol" aria-label="Filtrar rol">
                <option value="">Todos los roles</option>
                <option>Administrador</option>
                <option>Almacenista</option>
                <option>Vendedor</option>
            </select>

            <select id="filtro-estado" aria-label="Filtrar estado">
                <option value="">Todos los estados</option>
                <option>Activo</option>
                <option>Inactivo</option>
            </select>

            <button id="nuevo-empleado" class="btn verde">
                + Nuevo empleado
            </button>

        </section>

        <section class="indicadores">

            <article>
                <span>Total empleados</span>
                <strong id="total">—</strong>
            </article>

            <article>
                <span>Activos</span>
                <strong id="activos">—</strong>
            </article>

            <article>
                <span>Administradores activos</span>
                <strong id="administradores">—</strong>
            </article>

            <article>
                <span>Inactivos</span>
                <strong id="inactivos">—</strong>
            </article>

        </section>

        <p id="mensaje" role="status" aria-live="polite"></p>

        <section class="panel-tabla">

            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Documento</th>
                        <th>Correo</th>
                        <th>Teléfono</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody id="tabla-empleados"></tbody>
            </table>

        <p id="contador">Cargando empleados…</p>

        </section>

    </main>

</div>

<dialog id="dialogo-empleado">

    <form id="formulario-empleado" novalidate>

        <h2 id="titulo-formulario">Nuevo empleado</h2>

        <input type="hidden" name="id" id="empleado-id">

        <label>
            Nombre completo
            <input name="nombre" maxlength="100" required>
        </label>

        <label>
            Cédula de ciudadanía
            <input type="text" name="documento" inputmode="numeric"
                maxlength="10" pattern="(?!0+$)[0-9]{1,10}"
                title="De 1 a 10 dígitos. No puede contener solo ceros." required>
        </label>

        <label>
            Correo electrónico
            <input type="email" name="correo" maxlength="100" required>
        </label>

        <label>
            Teléfono
            <input type="tel" name="telefono" autocomplete="tel" maxlength="24"
                aria-describedby="ayuda-telefono-empleado">
            <small id="ayuda-telefono-empleado">Celular o fijo colombiano de 10 dígitos. +57 opcional, sin extensión.</small>
        </label>

        <label>
            Rol
            <select name="rol" required>
                <option value="Almacenista">Almacenista</option>
                <option value="Administrador">Administrador</option>
            </select>
        </label>

        <div id="campos-clave">

            <label>
                Contraseña
                <input
                    type="password"
                    name="clave"
                    minlength="8"
                    autocomplete="new-password"
                >
            </label>

            <label>
                Confirmar contraseña
                <input
                    type="password"
                    name="confirmacion"
                    minlength="8"
                    autocomplete="new-password"
                >
            </label>

        </div>

        <div class="acciones-form">

            <button type="button" id="cancelar-empleado" class="btn gris">
                Cancelar
            </button>

            <button type="submit" class="btn verde">
                Guardar
            </button>

        </div>

        <p class="error-form" role="alert"></p>

    </form>

</dialog>

<dialog id="dialogo-clave">

    <form id="formulario-clave">

        <h2>Restablecer contraseña</h2>

        <p id="nombre-cambio-clave"></p>

        <input type="hidden" name="id">

        <label>
            Nueva contraseña
            <input
                type="password"
                name="clave"
                minlength="8"
                autocomplete="new-password"
                required
            >
        </label>

        <label>
            Confirmar contraseña
            <input
                type="password"
                name="confirmacion"
                minlength="8"
                autocomplete="new-password"
                required
            >
        </label>

        <div class="acciones-form">

            <button type="button" id="cancelar-clave" class="btn gris">
                Cancelar
            </button>

            <button type="submit" class="btn verde">
                Actualizar contraseña
            </button>

        </div>

        <p class="error-form" role="alert"></p>

    </form>

</dialog>

</body>
</html>

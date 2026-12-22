<?php

// Componente de navegacion para paginas autenticadas.

if (!isset($usuario) || !is_array($usuario)) {

    http_response_code(403);

    exit("Acceso no autorizado");
}

$moduloActual = $moduloActual ?? "";
$puedeVerInicio = in_array($usuario["rol"], ["Administrador", "Almacenista"], true);

?>

<header class="encabezado">

    <a
        href="<?= $puedeVerInicio ? 'index.php' : 'inventario.php' ?>"
        class="logo"
        aria-label="<?= $puedeVerInicio ? 'Utorepuestos, inicio' : 'Utorepuestos, inventario' ?>"
    >
        <img src="logo.png" alt="Utorepuestos">
    </a>

    <nav aria-label="Principal">

        <ul class="menu">

            <?php if ($puedeVerInicio): ?>
                <li>
                    <a
                        href="index.php"
                        <?= $moduloActual === "inicio"
                            ? 'class="activo" aria-current="page"'
                            : "" ?>
                    >
                        Inicio
                    </a>
                </li>
            <?php endif; ?>

            <li>
                <a
                    href="inventario.php"
                    <?= $moduloActual === "inventario"
                        ? 'class="activo" aria-current="page"'
                        : "" ?>
                >
                    Inventario
                </a>
            </li>

            <li>
                <a
                    href="proveedores.php"
                    <?= $moduloActual === "proveedores"
                        ? 'class="activo" aria-current="page"'
                        : "" ?>
                >
                    Proveedores
                </a>
            </li>

            <?php if (in_array($usuario["rol"], ["Administrador", "Almacenista"], true)): ?>
                <li>
                    <a
                        href="compras.php"
                        <?= $moduloActual === "compras"
                            ? 'class="activo" aria-current="page"'
                            : "" ?>
                    >
                        Compras
                    </a>
                </li>
            <?php endif; ?>

        </ul>

    </nav>

    <div class="cuenta-usuario">

        <button
            type="button"
            class="usuario"
            popovertarget="menu-usuario"
            aria-label="Mi cuenta"
        >
            <i class="fa-solid fa-user"></i>
        </button>

        <div id="menu-usuario" popover>

            <div class="cuenta-informacion">

                <i class="fa-solid fa-circle-user"></i>

                <div>

                    <strong>
                        <?= htmlspecialchars(
                            $usuario["nombre"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </strong>

                    <span>
                        <?= htmlspecialchars(
                            $usuario["rol"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </span>

                </div>

            </div>

            <hr>

            <?php if ($usuario["rol"] === "Administrador"): ?>

                <a
                    href="empleados.php"
                    class="cuenta-opcion"
                    <?= $moduloActual === "empleados"
                        ? 'aria-current="page"'
                        : "" ?>
                >
                    <i class="fa-solid fa-users"></i>
                    Gestión de empleados
                </a>

                <hr>

            <?php endif; ?>

            <button
                type="button"
                id="boton-cerrar-sesion"
                class="cuenta-opcion cuenta-salir"
            >
                <i class="fa-solid fa-right-from-bracket"></i>
                Cerrar sesión
            </button>

            <p
                id="mensaje-cuenta"
                role="alert"
                hidden
            ></p>

        </div>

    </div>

</header>

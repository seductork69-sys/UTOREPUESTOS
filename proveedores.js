"use strict";

const API = "./public/api/proveedores.php";

const $ = id => document.getElementById(id);

const tabla = $("tabla-proveedores");

const buscador = $("buscar-proveedor");

const filtroEstado = $("filtro-estado");

let proveedores = [];

let usuarioActual = null;

let csrfToken = "";

let datosCargados = false;

const dialogoProveedor =  $("dialogo-proveedor");

const formularioProveedor = $("formulario-proveedor");

const botonNuevoProveedor = $("nuevo-proveedor");

let guardandoProveedor = false;

// ========================================
// 1. AUTENTICACION
// ========================================

async function cargarSesion() {

    const respuesta = await fetch(
        "./public/api/sesion.php",
        {
            credentials: "same-origin",
            cache: "no-store"
        }
    );

    if (respuesta.status === 401) {

        window.location.replace("login.html");

        throw new Error("Debe iniciar sesion");
    }

    const datos = await respuesta.json();

    if (!respuesta.ok || !datos.autenticado) {

        throw new Error(
            "No se pudo verificar la sesion"
        );
    }

    const rolesPermitidos = [
        "Administrador",
        "Almacenista"
    ];

    if (!rolesPermitidos.includes(datos.usuario.rol)) {

        throw new Error("Acceso no autorizado");
    }

    usuarioActual = datos.usuario;

    csrfToken = datos.csrf_token;
}

function esAdministrador() {

    return usuarioActual?.rol === "Administrador";
}

// ========================================
// 2. SOLICITUDES A LA API
// ========================================

async function solicitar(
    metodo = "GET",
    datos = null,
    id = null
) {

    const url = id === null
        ? API
        : `${API}?id=${encodeURIComponent(id)}`;

    const opciones = {

        method: metodo,

        credentials: "same-origin",

        cache: "no-store",

        headers: {}
    };

    if (metodo !== "GET") {

        opciones.headers["X-CSRF-Token"] = csrfToken;
    }

    if (datos !== null) {

        opciones.headers["Content-Type"] =
            "application/json";

        opciones.body = JSON.stringify(datos);
    }

    const respuesta = await fetch(
        url,
        opciones
    );

    if (respuesta.status === 401) {

        window.location.replace("login.html");

        throw new Error("Sesion expirada");
    }

    const resultado = await respuesta.json();

    if (!respuesta.ok) {

        throw new Error(
            resultado.mensaje ||
            "Error al procesar la solicitud"
        );
    }

    return resultado;
}

// ========================================
// 3. CARGAR PROVEEDORES
// ========================================

async function cargarProveedores() {

    const resultado = await solicitar();

    if (!Array.isArray(resultado.proveedores)) {

        throw new Error(
            "Respuesta de proveedores invalida"
        );
    }

    proveedores = resultado.proveedores;

    datosCargados = true;

    actualizarIndicadores();

    renderizarProveedores();
}

// ========================================
// 4. INDICADORES
// ========================================

function actualizarIndicadores() {

    $("total-proveedores").textContent =
        proveedores.length;

    $("proveedores-activos").textContent =
        proveedores.filter(
            p => p.estado === "Activo"
        ).length;

    $("proveedores-inactivos").textContent =
        proveedores.filter(
            p => p.estado === "Inactivo"
        ).length;
}

// ========================================
// 5. BUSQUEDA Y FILTROS
// ========================================

function filtrarProveedores() {

    const texto = buscador.value
        .trim()
        .toLowerCase();

    const estado = filtroEstado.value;

    return proveedores.filter(proveedor => {

        const contenido = [

            proveedor.nombre,

            proveedor.nit,

            proveedor.telefono,

            proveedor.correo

        ].join(" ").toLowerCase();

        const coincideTexto =
            contenido.includes(texto);

        const coincideEstado =
            estado === "" ||
            proveedor.estado === estado;

        return coincideTexto && coincideEstado;
    });
}

// ========================================
// 6. RENDERIZAR TABLA
// ========================================

function renderizarProveedores() {

    if (!datosCargados) {

        return;
    }

    const visibles = filtrarProveedores();

    tabla.replaceChildren();

    for (const proveedor of visibles) {

        const fila = tabla.insertRow();

        // ID.
        fila.insertCell().textContent =
            proveedor.id;

        // Nombre.
        const celdaNombre = fila.insertCell();

        celdaNombre.className = "izq";

        celdaNombre.textContent =
            proveedor.nombre;

        // NIT.
        fila.insertCell().textContent =
            proveedor.nit;

        // Telefono.
        fila.insertCell().textContent =
            proveedor.telefono || "—";

        // Correo.
        const celdaCorreo = fila.insertCell();

        celdaCorreo.className = "correo";

        celdaCorreo.textContent =
            proveedor.correo || "—";

        // Estado.
        const celdaEstado = fila.insertCell();

        const estadoVisual =
            document.createElement("span");

        estadoVisual.textContent =
            proveedor.estado;

        estadoVisual.className =
            proveedor.estado === "Activo"
                ? "estado activo"
                : "estado cerrado";

        celdaEstado.appendChild(estadoVisual);

        // Acciones disponibles según el rol.

const celdaAcciones = fila.insertCell();

const acciones = document.createElement("div");

acciones.className = "acciones";

// Consulta disponible para ambos roles.

const botonProductos = document.createElement("button");

botonProductos.type = "button";

botonProductos.className =
    "btn-mini btn-productos";

botonProductos.textContent = "Productos";

botonProductos.addEventListener(
    "click",
    () => abrirAsociaciones(proveedor)
);

acciones.appendChild(botonProductos);

// Operaciones exclusivas del administrador.

if (esAdministrador()) {

    const botonEditar =
        document.createElement("button");

    botonEditar.type = "button";

    botonEditar.className =
        "btn-mini btn-editar";

    botonEditar.textContent = "Editar";

    botonEditar.addEventListener(
        "click",
        () => abrirEdicion(proveedor)
    );

    acciones.appendChild(botonEditar);

    const activo =
        proveedor.estado === "Activo";

    const botonEstado =
        document.createElement("button");

    botonEstado.type = "button";

    botonEstado.className = activo
        ? "btn-mini btn-desactivar"
        : "btn-mini btn-reactivar";

    botonEstado.textContent = activo
        ? "Desactivar"
        : "Reactivar";

    botonEstado.addEventListener(
        "click",
        () => cambiarEstadoProveedor(proveedor)
    );

    acciones.appendChild(botonEstado);
}

celdaAcciones.appendChild(acciones);

    }
    // Estado vacio.

    if (visibles.length === 0) {

        const fila = tabla.insertRow();

        const celda = fila.insertCell();

        celda.colSpan =
            7;

        celda.textContent =
            "No se encontraron proveedores";
    }

    // Contador.

    $("contador-proveedores").textContent =
        `Mostrando ${visibles.length} de ` +
        `${proveedores.length} proveedores`;
}

// ========================================
// 7. MENSAJES
// ========================================

function mostrarMensaje(texto, error = false) {

    const mensaje = $("mensaje-proveedores");

    mensaje.textContent = texto;

    mensaje.classList.toggle("error", error);
}

// ========================================
// FORMULARIO DE CREACION Y EDICION
// ========================================

const camposIdentificacionProveedor = ["nit", "telefono"];
for (const campo of camposIdentificacionProveedor) {
    const entrada = formularioProveedor?.elements[campo];
    if (!entrada) continue;
    entrada.addEventListener("input", () => entrada.setCustomValidity(""));
    entrada.addEventListener("paste", evento => {
        const texto = evento.clipboardData?.getData("text/plain") ?? "";
        const longitud = entrada.value.length - (entrada.selectionEnd - entrada.selectionStart) + texto.length;
        if (/[\r\n]/.test(texto) || longitud > entrada.maxLength) {
            evento.preventDefault();
            entrada.setCustomValidity("Ingrese el valor completo en una sola línea y dentro del límite del campo.");
            entrada.reportValidity();
        }
    });
}

function prepararFormulario() {

    formularioProveedor.reset();
    for (const campo of camposIdentificacionProveedor) {
        formularioProveedor.elements[campo].setCustomValidity("");
    }

    $("error-formulario-proveedor")
        .textContent = "";
}

function abrirNuevoProveedor() {

    if (
        !esAdministrador() ||
        !datosCargados ||
        guardandoProveedor
    ) {

        return;
    }

    prepararFormulario();

    formularioProveedor.elements.id.value = "";

    $("titulo-formulario-proveedor")
        .textContent = "Nuevo proveedor";

    dialogoProveedor.showModal();
}

function abrirEdicion(proveedor) {

    if (
        !esAdministrador() ||
        !datosCargados ||
        guardandoProveedor
    ) {

        return;
    }

    prepararFormulario();

    $("titulo-formulario-proveedor")
        .textContent = "Editar proveedor";

    const campos =
        formularioProveedor.elements;

    campos.id.value = proveedor.id;

    campos.nombre.value = proveedor.nombre;

    for (const campo of camposIdentificacionProveedor) {
        const valor = proveedor[campo] ?? "";
        campos[campo].value = valor;
        if (/[\r\n]/.test(valor)) {
            campos[campo].setCustomValidity("Corrija los saltos de línea del valor almacenado.");
        }
    }

    campos.correo.value =
        proveedor.correo || "";

    dialogoProveedor.showModal();
}

// ========================================
// GUARDAR PROVEEDOR
// ========================================

async function guardarProveedor(evento) {

    evento.preventDefault();

    if (
        !esAdministrador() ||
        guardandoProveedor
    ) {

        return;
    }

    const campos =
        formularioProveedor.elements;

    const id = campos.id.value;

    const editando = id !== "";

    const datos = {

        nombre: campos.nombre.value.trim(),

        nit: campos.nit.value,

        telefono: normalizarTelefonoColombiano(campos.telefono.value),

        correo: campos.correo.value.trim()
    };

    const errorFormulario =
        $("error-formulario-proveedor");

    errorFormulario.textContent = "";

    if (datos.telefono === null) {
        errorFormulario.textContent =
            "Ingrese un celular o fijo colombiano, con +57 opcional y sin extensión.";
        campos.telefono.focus();
        return;
    }

    if (
        datos.nombre === "" ||
        datos.nit === ""
    ) {

        errorFormulario.textContent =
            "El nombre y el NIT son obligatorios";

        return;
    }

    if (editando) {

        datos.id = Number(id);
    }

    const botonGuardar =
        formularioProveedor.querySelector(
            '[type="submit"]'
        );

    const botonCancelar =
        $("cancelar-proveedor");

    guardandoProveedor = true;

    botonGuardar.disabled = true;

    botonCancelar.disabled = true;

    botonGuardar.textContent = "Guardando...";

    try {

        const resultado = await solicitar(

            editando ? "PUT" : "POST",

            datos
        );

        dialogoProveedor.close();

        formularioProveedor.reset();

        await refrescarDespuesDeGuardar(
            resultado.mensaje
        );

    } catch (error) {

        errorFormulario.textContent =
            error.message;

    } finally {

        guardandoProveedor = false;

        botonGuardar.disabled = false;

        botonCancelar.disabled = false;

        botonGuardar.textContent =
            "Guardar proveedor";
    }
}

// ========================================
// ACTUALIZAR INTERFAZ DESPUES DE GUARDAR
// ========================================

async function refrescarDespuesDeGuardar(
    mensaje
) {

    try {

        await cargarProveedores();

        mostrarMensaje(mensaje);

    } catch {

        datosCargados = false;

        tabla.replaceChildren();

        const fila = tabla.insertRow();

        const celda = fila.insertCell();

        celda.colSpan =
            7;

        celda.textContent =
            "Recargue la pagina para actualizar los datos";

        $("total-proveedores").textContent = "—";

        $("proveedores-activos").textContent = "—";

        $("proveedores-inactivos").textContent = "—";

        $("contador-proveedores").textContent =
            "Actualizacion pendiente";

        if (botonNuevoProveedor) {

            botonNuevoProveedor.disabled = true;
        }

        mostrarMensaje(
            "Los cambios se guardaron, pero no se pudo actualizar la tabla. Recargue la pagina.",
            true
        );
    }
}

// ========================================
// ACTIVACION Y DESACTIVACION DE PROVEEDORES
// ========================================

async function cambiarEstadoProveedor(proveedor) {

    if (
        !esAdministrador() ||
        !datosCargados ||
        guardandoProveedor
    ) {

        return;
    }

    const activo =
        proveedor.estado === "Activo";

    const accion =
        activo ? "desactivar" : "reactivar";

    const confirmar = window.confirm(
        `¿Desea ${accion} al proveedor "${proveedor.nombre}"?`
    );

    if (!confirmar) {

        return;
    }

    guardandoProveedor = true;

    mostrarMensaje("");

    const botones = [
        ...tabla.querySelectorAll("button")
    ];

    if (botonNuevoProveedor) {

        botones.push(botonNuevoProveedor);
    }

    botones.forEach(boton => {

        boton.disabled = true;
    });

    try {

        const resultado = await solicitar(

            activo ? "DELETE" : "PATCH",

            null,

            proveedor.id
        );

        await refrescarDespuesDeGuardar(
            resultado.mensaje
        );

    } catch (error) {

        mostrarMensaje(
            error.message,
            true
        );

    } finally {

        guardandoProveedor = false;

        if (datosCargados) {

            botones.forEach(boton => {

                boton.disabled = false;
            });
        }
    }
}

// ========================================
// CIERRE DE SESION
// ========================================

async function cerrarSesion() {

    if (guardandoProveedor) {
        return;
    }

    if (!window.confirm("¿Desea cerrar la sesión?")) {
        return;
    }

    const boton = $("boton-cerrar-sesion");

    const mensajeCuenta = $("mensaje-cuenta");

    mensajeCuenta.hidden = true;    

    guardandoProveedor = true;

    boton.disabled = true;

    try {

        const respuesta = await fetch(
            "./public/api/logout.php",
            {
                method: "POST",
                credentials: "same-origin",
                cache: "no-store",
                headers: {
                    "X-CSRF-Token": csrfToken
                }
            }
        );

        if (!respuesta.ok && respuesta.status !== 401) {

            throw new Error(
                "No se pudo cerrar la sesión"
            );
        }

        csrfToken = "";

        usuarioActual = null;

        window.location.replace("login.html");

    } catch (error) {

    mensajeCuenta.textContent = error.message;

    mensajeCuenta.hidden = false;

    } finally {

        guardandoProveedor = false;

        boton.disabled = false;
    }
}

// ========================================
// PERSONALIZACION DE LA VISTA
// ========================================

function personalizarVista() {

    const resumen =
        document.querySelector(".resumen");

    const tablaVisual =
        document.querySelector(".tabla-proveedores");

    resumen.classList.toggle(
        "resumen-oculto",
        !$("ver-resumen").checked
    );

    tablaVisual.classList.toggle(
        "tabla-compacta",
        $("tam-compacto").checked
    );

    tablaVisual.classList.toggle(
        "tabla-grande",
        $("tam-grande").checked
    );
}

// ========================================
// 8. EVENTOS
// ========================================

[
    "ver-resumen",
    "tam-compacto",
    "tam-normal",
    "tam-grande"
].forEach(id => {

    $(id)?.addEventListener(
        "change",
        personalizarVista
    );
});

personalizarVista();

$("boton-cerrar-sesion")?.addEventListener(
    "click",
    cerrarSesion
);

buscador.addEventListener(
    "input",
    renderizarProveedores
);

filtroEstado.addEventListener(
    "change",
    renderizarProveedores
);

if (
    botonNuevoProveedor &&
    formularioProveedor &&
    dialogoProveedor
) {

    botonNuevoProveedor.addEventListener(
        "click",
        abrirNuevoProveedor
    );

    $("cancelar-proveedor").addEventListener(
        "click",
        () => {

            if (!guardandoProveedor) {

                dialogoProveedor.close();
            }
        }
    );

    formularioProveedor.addEventListener(
        "submit",
        guardarProveedor
    );

    dialogoProveedor.addEventListener(
        "cancel",
        evento => {

            if (guardandoProveedor) {

                evento.preventDefault();
            }
        }
    );
}

// ========================================
// 9. INICIALIZACION
// ========================================

async function iniciar() {

    try {

        await cargarSesion();

        await cargarProveedores();

        if (
    esAdministrador() &&
    botonNuevoProveedor
) {

    botonNuevoProveedor.disabled = false;
}

    } catch (error) {

        datosCargados = false;

        mostrarMensaje(error.message, true);

        tabla.replaceChildren();

        const fila = tabla.insertRow();

        const celda = fila.insertCell();

        celda.colSpan =
            7;

        celda.textContent =
            "No fue posible cargar los proveedores";

        $("contador-proveedores").textContent =
            "Consulta no disponible";
    }
}

iniciar();

window.addEventListener("pageshow", function (evento) {

    if (evento.persisted) {

        window.location.reload();
    }
});

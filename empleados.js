"use strict";

const API = "./public/api/empleados.php";

const $ = id => document.getElementById(id);

const tabla = $("tabla-empleados");
const dialogoEmpleado = $("dialogo-empleado");
const formularioEmpleado = $("formulario-empleado");
const dialogoClave = $("dialogo-clave");
const formularioClave = $("formulario-clave");

let empleados = null;
let usuarioActual = null;
let csrfToken = "";

// ========================================
// AUTENTICACION Y PETICIONES HTTP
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
        throw new Error("Sesion expirada");
    }

    const datos = await respuesta.json();

    if (!respuesta.ok || !datos.autenticado) {
        throw new Error("No se pudo verificar la sesion");
    }

    if (datos.usuario.rol !== "Administrador") {
        window.location.replace("inventario.php");
        throw new Error("Acceso no autorizado");
    }

    usuarioActual = datos.usuario;
    csrfToken = datos.csrf_token;
}

async function solicitar(metodo = "GET", datos = null) {

    const opciones = {
        method: metodo,
        credentials: "same-origin",
        cache: "no-store",
        headers: {}
    };

    if (metodo !== "GET") {

        opciones.headers["Content-Type"] =
            "application/json";

        opciones.headers["X-CSRF-Token"] =
            csrfToken;

        opciones.body = JSON.stringify(datos);
    }

    const respuesta = await fetch(API, opciones);

    if (respuesta.status === 401) {
        window.location.replace("login.html");
        throw new Error("Debe iniciar sesion");
    }

    const resultado = await respuesta.json();

    if (!respuesta.ok) {
        throw new Error(
            resultado.detalle ||
            resultado.mensaje ||
            "Error al procesar la solicitud"
        );
    }

    return resultado;
}

// ========================================
// CONSULTA Y RENDERIZADO
// ========================================

async function cargarEmpleados() {

    const datos = await solicitar();

    if (!Array.isArray(datos)) {
        throw new Error("Respuesta de empleados invalida");
    }

    empleados = datos;

    actualizarIndicadores();
    renderizarEmpleados();
}

function actualizarIndicadores() {

    $("total").textContent = empleados.length;

    $("activos").textContent = empleados.filter(
        e => e.estado === "Activo"
    ).length;

    $("inactivos").textContent = empleados.filter(
        e => e.estado === "Inactivo"
    ).length;

    $("administradores").textContent = empleados.filter(
        e => e.rol === "Administrador" &&
             e.estado === "Activo"
    ).length;
}

function renderizarEmpleados() {
    if (empleados === null) return;

    const busqueda = $("buscar-empleado")
        .value.trim().toLowerCase();

    const rol = $("filtro-rol").value;

    const estado = $("filtro-estado").value;

    const visibles = empleados.filter(e => {

        const texto = [
            e.nombre,
            e.documento,
            e.correo
        ].join(" ").toLowerCase();

        return texto.includes(busqueda) &&
            (!rol || e.rol === rol) &&
            (!estado || e.estado === estado);
    });

    tabla.replaceChildren();

    for (const empleado of visibles) {

        const fila = tabla.insertRow();

        const campos = [
            empleado.nombre,
            empleado.documento,
            empleado.correo,
            empleado.telefono || "—",
            empleado.rol
        ];

        for (const campo of campos) {
            fila.insertCell().textContent = campo;
        }

        const celdaEstado = fila.insertCell();

        const estadoVisual = document.createElement("span");

        estadoVisual.textContent = empleado.estado;

        estadoVisual.className =
            empleado.estado === "Activo"
                ? "estado activo"
                : "estado inactivo";

        celdaEstado.appendChild(estadoVisual);

        const celdaAcciones = fila.insertCell();

        const acciones = document.createElement("div");

        acciones.className = "acciones";

        const esCuentaActual =
            Number(empleado.id) === Number(usuarioActual.id);

        const botonEditar = crearBoton(
            "Editar",
            "azul",
            () => abrirEdicion(empleado)
        );

        const botonClave = crearBoton(
            "Contraseña",
            "gris",
            () => abrirCambioClave(empleado)
        );

        const activo = empleado.estado === "Activo";

        const botonEstado = crearBoton(
            activo ? "Desactivar" : "Activar",
            activo ? "rojo" : "verde",
            () => cambiarEstado(empleado)
        );

        botonEstado.disabled = esCuentaActual;

        acciones.append(
            botonEditar,
            botonClave,
            botonEstado
        );

        celdaAcciones.appendChild(acciones);
    }

    if (visibles.length === 0) {

        const fila = tabla.insertRow();
        const celda = fila.insertCell();

        celda.colSpan = 7;
        celda.textContent = "No se encontraron empleados";
    }

    $("contador").textContent =
        `Mostrando ${visibles.length} de ${empleados.length} empleados`;
}

function crearBoton(texto, color, accion) {

    const boton = document.createElement("button");

    boton.type = "button";
    boton.className = `btn ${color}`;
    boton.textContent = texto;

    boton.addEventListener("click", accion);

    return boton;
}

// ========================================
// CREAR Y EDITAR EMPLEADOS
// ========================================

const camposPersonales = ["nombre", "documento", "telefono"];
const recortarEspacios = texto => texto.replace(/^ +| +$/g, "");

function validarCamposPersonales(campos) {

    const nombre = campos.nombre.value;
    const sinUnionesValidas = nombre.replace(
        /(?<=[\p{L}\p{M}])[\u200C\u200D](?=[\p{L}\p{M}])/gu,
        ""
    );
    const controles = /[\p{Cc}\p{Cf}\p{Zl}\p{Zp}\u034F\u115F\u1160\u3164\uFFA0]/u;

    campos.nombre.setCustomValidity("");
    if (controles.test(sinUnionesValidas)) {
        campos.nombre.setCustomValidity("El nombre contiene caracteres de control o invisibles no permitidos.");
    } else {
        campos.nombre.value = recortarEspacios(nombre);
        if (!/\p{L}/u.test(campos.nombre.value)) {
            campos.nombre.setCustomValidity("El nombre debe contener al menos una letra.");
        } else if (Array.from(campos.nombre.value).length > 100) {
            campos.nombre.setCustomValidity("El nombre debe tener como máximo 100 caracteres.");
        }
    }

    campos.documento.value = recortarEspacios(campos.documento.value);
    campos.documento.setCustomValidity(
        /^[0-9]{1,10}$/.test(campos.documento.value) && /[1-9]/.test(campos.documento.value)
            ? ""
            : "La cédula debe tener de 1 a 10 dígitos y no puede contener solo ceros."
    );
    const telefono = normalizarTelefonoColombiano(campos.telefono.value);
    campos.telefono.setCustomValidity(
        telefono === null ? "Ingrese un celular o fijo colombiano, con +57 opcional y sin extensión." : ""
    );
    if (telefono !== null) {
        campos.telefono.value = telefono;
    }

    // Intervención explícita si el navegador eliminó saltos de un valor anterior.
    for (const campo of camposPersonales) {
        if (campos[campo].dataset.requiereCorreccion === "true") {
            campos[campo].setCustomValidity("Corrija los caracteres no permitidos de este campo.");
        }
    }
}

for (const campo of camposPersonales) {
    const entrada = formularioEmpleado.elements[campo];
    entrada.addEventListener("input", () => {
        delete entrada.dataset.requiereCorreccion;
        entrada.setCustomValidity("");
    });
    entrada.addEventListener("paste", evento => {
        const texto = evento.clipboardData?.getData("text/plain") ?? "";
        const resultado = entrada.value.slice(0, entrada.selectionStart) +
            texto + entrada.value.slice(entrada.selectionEnd);
        const tieneSaltos = /[\r\n]/.test(texto);

        if (!tieneSaltos && resultado.length <= entrada.maxLength) {
            return;
        }

        evento.preventDefault();
        const normalizado = recortarEspacios(resultado);
        if (!tieneSaltos && normalizado.length <= entrada.maxLength) {
            entrada.value = normalizado;
            entrada.dispatchEvent(new Event("input"));
            return;
        }

        entrada.dataset.requiereCorreccion = "true";
        entrada.setCustomValidity(tieneSaltos
            ? "Pegue el valor en una sola línea."
            : "El valor pegado supera la longitud permitida.");
        entrada.reportValidity();
    });
}

function prepararFormulario(editando) {

    formularioEmpleado.reset();

    for (const campo of camposPersonales) {
        const entrada = formularioEmpleado.elements[campo];
        entrada.setCustomValidity("");
        delete entrada.dataset.requiereCorreccion;
    }

    formularioEmpleado.querySelector(
        ".error-form"
    ).textContent = "";

    $("campos-clave").hidden = editando;

    formularioEmpleado.elements.clave.required =
        !editando;

    formularioEmpleado.elements.confirmacion.required =
        !editando;

    formularioEmpleado.elements.rol.disabled = false;
}

function abrirNuevo() {

    prepararFormulario(false);

    $("empleado-id").value = "";

    $("titulo-formulario").textContent =
        "Nuevo empleado";

    formularioEmpleado.elements.rol.value =
        "Almacenista";

    dialogoEmpleado.showModal();
}

function abrirEdicion(empleado) {

    prepararFormulario(true);

    $("titulo-formulario").textContent =
        "Editar empleado";

    const campos = formularioEmpleado.elements;

    campos.id.value = empleado.id;
    for (const campo of camposPersonales) {
        const valor = empleado[campo] ?? "";
        campos[campo].value = valor;
        if (/[\r\n]/.test(valor)) {
            campos[campo].dataset.requiereCorreccion = "true";
        }
    }
    campos.correo.value = empleado.correo;

    campos.rol.value = empleado.rol;

    if (Number(empleado.id) === Number(usuarioActual.id)) {
        campos.rol.disabled = true;
    }

    if (empleado.rol === "Vendedor") {
        formularioEmpleado.querySelector(
            ".error-form"
        ).textContent =
            "Seleccione un rol habilitado para esta version.";
    }

    dialogoEmpleado.showModal();
}

formularioEmpleado.addEventListener(
    "submit",
    async evento => {

        evento.preventDefault();

        const campos = formularioEmpleado.elements;

        const id = campos.id.value;

        const editando = id !== "";

        validarCamposPersonales(campos);
        if (!formularioEmpleado.reportValidity()) {
            return;
        }

        const datos = {
            nombre: campos.nombre.value,
            documento: campos.documento.value,
            correo: campos.correo.value.trim(),
            telefono: campos.telefono.value,
            rol: campos.rol.value
        };

        const error = formularioEmpleado.querySelector(
            ".error-form"
        );

        error.textContent = "";

        if (editando) {

            datos.id = id;

        } else {

            if (
                campos.clave.value !==
                campos.confirmacion.value
            ) {
                error.textContent =
                    "Las contraseñas no coinciden";
                return;
            }

            datos.clave = campos.clave.value;
        }

        const boton = formularioEmpleado.querySelector(
            '[type="submit"]'
        );

        boton.disabled = true;

        try {

            const resultado = await solicitar(
                editando ? "PUT" : "POST",
                datos
            );

            dialogoEmpleado.close();
            formularioEmpleado.reset();

            await refrescarDespuesDeGuardar(
                resultado.mensaje
            );

        } catch (e) {

            error.textContent = e.message;

        } finally {

            boton.disabled = false;
        }
    }
);

// ========================================
// RESTABLECER CONTRASENA
// ========================================

function abrirCambioClave(empleado) {

    formularioClave.reset();

    formularioClave.querySelector(
        ".error-form"
    ).textContent = "";

    formularioClave.elements.id.value =
        empleado.id;

    $("nombre-cambio-clave").textContent =
        empleado.nombre;

    dialogoClave.showModal();
}

formularioClave.addEventListener(
    "submit",
    async evento => {

        evento.preventDefault();

        const campos = formularioClave.elements;

        const error = formularioClave.querySelector(
            ".error-form"
        );

        error.textContent = "";

        if (
            campos.clave.value !==
            campos.confirmacion.value
        ) {
            error.textContent =
                "Las contraseñas no coinciden";
            return;
        }

        const boton = formularioClave.querySelector(
            '[type="submit"]'
        );

        boton.disabled = true;

        try {

            const resultado = await solicitar(
                "PATCH",
                {
                    id: Number(campos.id.value),
                    accion: "clave",
                    clave: campos.clave.value
                }
            );

            dialogoClave.close();

            formularioClave.reset();

            mostrarMensaje(resultado.mensaje);

        } catch (e) {

            error.textContent = e.message;

        } finally {

            boton.disabled = false;
        }
    }
);

// ========================================
// ACTIVAR Y DESACTIVAR
// ========================================

async function cambiarEstado(empleado) {

    const nuevoEstado =
        empleado.estado === "Activo"
            ? "Inactivo"
            : "Activo";

    const confirmar = window.confirm(
        `¿Cambiar el estado de ${empleado.nombre} a ${nuevoEstado}?`
    );

    if (!confirmar) {
        return;
    }

    try {

        const resultado = await solicitar(
            "PATCH",
            {
                id: Number(empleado.id),
                accion: "estado",
                estado: nuevoEstado
            }
        );

        await refrescarDespuesDeGuardar(
            resultado.mensaje
        );

    } catch (e) {

        mostrarMensaje(e.message, true);
    }
}

// ========================================
// MENSAJES
// ========================================

function mostrarMensaje(texto, error = false) {

    const mensaje = $("mensaje");

    mensaje.textContent = texto;

    mensaje.classList.toggle("error", error);
}

async function refrescarDespuesDeGuardar(mensaje) {

    try {

        await cargarEmpleados();

        mostrarMensaje(mensaje);

    } catch {

        mostrarMensaje(
            "Cambios guardados. Recargue la pagina para actualizar la tabla.",
            true
        );
    }
}

// ========================================
// EVENTOS E INICIALIZACION
// ========================================

$("nuevo-empleado").addEventListener(
    "click",
    abrirNuevo
);

$("cancelar-empleado").addEventListener(
    "click",
    () => dialogoEmpleado.close()
);

$("cancelar-clave").addEventListener(
    "click",
    () => dialogoClave.close()
);

$("buscar-empleado").addEventListener(
    "input",
    renderizarEmpleados
);

$("filtro-rol").addEventListener(
    "change",
    renderizarEmpleados
);

$("filtro-estado").addEventListener(
    "change",
    renderizarEmpleados
);

$("nuevo-empleado").disabled = true;

async function iniciar() {

    try {

        await cargarSesion();

        await cargarEmpleados();

        $("nuevo-empleado").disabled = false;

    } catch (e) {

        mostrarMensaje(e.message, true);
        $("contador").textContent = "No se pudo cargar el listado de empleados.";
    }
}

iniciar();


// ========================================
// CIERRE DE SESION DESDE EL MENU COMPARTIDO
// ========================================

$("boton-cerrar-sesion").addEventListener(
    "click",
    async () => {

        if (!window.confirm("¿Desea cerrar la sesión?")) {

            return;
        }

        const boton = $("boton-cerrar-sesion");

        const mensajeCuenta = $("mensaje-cuenta");

        boton.disabled = true;

        mensajeCuenta.hidden = true;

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

            if (
                respuesta.ok ||
                respuesta.status === 401
            ) {

                window.location.replace("login.html");

                return;
            }

            throw new Error(
                "No fue posible cerrar la sesión"
            );

        } catch (error) {

            mensajeCuenta.textContent = error.message;

            mensajeCuenta.hidden = false;

        } finally {

            boton.disabled = false;
        }
    }
);

window.addEventListener("pageshow", function (evento) {

    if (evento.persisted) {

        window.location.reload();
    }
});

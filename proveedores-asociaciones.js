"use strict";

// ========================================
// PROV-004 - ASOCIACIONES PRODUCTO PROVEEDOR
// ========================================

const API_ASOCIACIONES =
    "./public/api/productos_proveedores.php";

const API_PRODUCTOS_ASOCIACIONES =
    "./public/api/productos.php";

const dialogoAsociaciones =
    $("dialogo-asociaciones");

const tablaAsociaciones =
    $("tabla-asociaciones");

let proveedorAsociaciones = null;

let consultaAsociaciones = 0;

let asociacionesActuales = [];

let asociacionesCargadas = false;

let guardandoAsociacion = false;

let preparandoAsociacion = false;

let modoAsociacion = null;

let productoEnEdicion = null;

const formatoPrecioAsociaciones =
    new Intl.NumberFormat("es-CO", {
        style: "currency",
        currency: "COP",
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

// ========================================
// 1. SOLICITUDES HTTP
// ========================================

async function solicitarAsociaciones(
    metodo = "GET",
    datos = null,
    filtros = {},
    endpoint = API_ASOCIACIONES
) {

    const parametros = new URLSearchParams(filtros);

    const consulta = parametros.toString();

    const url = consulta
        ? `${endpoint}?${consulta}`
        : endpoint;

    const opciones = {
        method: metodo,
        credentials: "same-origin",
        cache: "no-store",
        headers: {}
    };

    if (metodo !== "GET") {

        opciones.headers["X-CSRF-Token"] =
            csrfToken;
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
            "No fue posible procesar la solicitud"
        );
    }

    return resultado;
}

// ========================================
// 2. MENSAJES
// ========================================

function mostrarMensajeAsociaciones(
    mensaje,
    error = false
) {

    const elemento = $("mensaje-asociaciones");

    elemento.textContent = mensaje;

    elemento.classList.toggle(
        "error",
        error
    );
}

function mostrarErrorFormularioAsociacion(
    mensaje
) {

    $("error-formulario-asociacion")
        .textContent = mensaje;
}

function mostrarFilaAsociaciones(mensaje) {

    tablaAsociaciones.replaceChildren();

    const fila = tablaAsociaciones.insertRow();

    const celda = fila.insertCell();

    celda.colSpan = esAdministrador() ? 6 : 5;

    celda.textContent = mensaje;
}

// ========================================
// 3. ESTADOS VISUALES
// ========================================

function crearEstadoAsociacion(estado) {

    const elemento =
        document.createElement("span");

    elemento.textContent = estado;

    elemento.className =
        estado === "Activo"
            ? "estado activo"
            : "estado cerrado";

    return elemento;
}

// ========================================
// 4. CREAR FORMULARIO ADMINISTRATIVO
// ========================================

function prepararInterfazAsociaciones() {

    const contenedor =
        document.createElement("section");

    contenedor.id = "gestion-asociaciones";

    contenedor.hidden = true;

    contenedor.innerHTML = `
        <div class="barra-asociaciones">

            <button
                type="button"
                id="nueva-asociacion"
                class="btn-asociacion-guardar"
                disabled
            >
                + Asociar producto
            </button>

            <p id="restriccion-asociaciones"></p>

        </div>

        <form
            id="formulario-asociacion"
            hidden
        >

            <h3 id="titulo-formulario-asociacion">
                Asociar producto
            </h3>

            <div class="campos-asociacion">

                <div class="campo-asociacion">

                    <label for="producto-asociacion">
                        Producto *
                    </label>

                    <select
                        id="producto-asociacion"
                        required
                    ></select>

                </div>

                <div class="campo-asociacion">

                    <label for="precio-asociacion">
                        Precio de referencia (COP)
                    </label>

                    <input
                        id="precio-asociacion"
                        type="text"
                        inputmode="decimal"
                        maxlength="11"
                        placeholder="Ejemplo: 45000.50"
                    >

                </div>

                <div class="campo-asociacion">

                    <label for="tiempo-asociacion">
                        Tiempo de entrega (dias)
                    </label>

                    <input
                        id="tiempo-asociacion"
                        type="text"
                        inputmode="numeric"
                        maxlength="10"
                        placeholder="Ejemplo: 3"
                    >

                </div>

            </div>

            <p class="ayuda-asociacion">
                Los campos comerciales son opcionales.
                Utilice punto para los decimales.
                El precio de referencia no modifica
                el precio de venta ni las existencias.
            </p>

            <p
                id="error-formulario-asociacion"
                role="alert"
            ></p>

            <div class="acciones-formulario">

                <button
                    type="button"
                    id="cancelar-asociacion"
                    class="cancelar-proveedor"
                >
                    Cancelar
                </button>

                <button
                    type="submit"
                    id="guardar-asociacion"
                    class="btn-asociacion-guardar"
                >
                    Guardar asociacion
                </button>

            </div>

        </form>
    `;

    const envoltorio =
        dialogoAsociaciones.querySelector(
            ".envoltorio-asociaciones"
        );

    envoltorio.before(contenedor);

    $("nueva-asociacion").addEventListener(
        "click",
        abrirNuevaAsociacion
    );

    $("cancelar-asociacion").addEventListener(
        "click",
        cerrarFormularioAsociacion
    );

    $("formulario-asociacion").addEventListener(
        "submit",
        guardarAsociacion
    );
}

prepararInterfazAsociaciones();

// ========================================
// 5. COLUMNA ADMINISTRATIVA
// ========================================

function configurarColumnasAsociaciones() {

    const fila = dialogoAsociaciones.querySelector(
        ".tabla-asociaciones thead tr"
    );

    let columna = $("columna-acciones-asociaciones");

    if (esAdministrador()) {

        if (!columna) {

            columna = document.createElement("th");

            columna.id =
                "columna-acciones-asociaciones";

            columna.textContent = "Acciones";

            fila.appendChild(columna);
        }

    } else if (columna) {

        columna.remove();
    }
}

// ========================================
// 6. PERMISOS COMERCIALES
// ========================================

function puedeCrearAsociacion() {

    return (
        esAdministrador() &&
        dialogoAsociaciones.open &&
        asociacionesCargadas &&
        proveedorAsociaciones !== null &&
        proveedorAsociaciones.estado === "Activo"
    );
}

function puedeEditarAsociacion(asociacion) {

    return (
        puedeCrearAsociacion() &&
        asociacion.estado === "Activo" &&
        asociacion.estado_producto === "Activo" &&
        asociacion.estado_proveedor === "Activo"
    );
}

function puedeCambiarEstadoAsociacion(asociacion) {

    if (
        !esAdministrador() ||
        !dialogoAsociaciones.open ||
        !asociacionesCargadas ||
        proveedorAsociaciones === null
    ) {
        return false;
    }

    if (asociacion.estado === "Activo") {

        return true;
    }

    if (asociacion.estado === "Inactivo") {

        return (
            proveedorAsociaciones.estado === "Activo" &&
            asociacion.estado_proveedor === "Activo" &&
            asociacion.estado_producto === "Activo"
        );
    }

    return false;
}

function actualizarControlesAsociaciones() {

    const gestion = $("gestion-asociaciones");

    gestion.hidden = !esAdministrador();

    const ocupado =
        guardandoAsociacion ||
        preparandoAsociacion;

    $("nueva-asociacion").disabled =
        !puedeCrearAsociacion() ||
        ocupado ||
        modoAsociacion !== null;

    $("restriccion-asociaciones").textContent =
        esAdministrador() &&
        proveedorAsociaciones?.estado !== "Activo"
            ? "Debe activar el proveedor para asociar o editar productos."
            : "";

    $("cerrar-asociaciones").disabled = ocupado;

    $("cancelar-asociacion").disabled =
        guardandoAsociacion;

    $("guardar-asociacion").disabled = ocupado;

    $("producto-asociacion").disabled =
        ocupado || modoAsociacion === "editar";

    $("precio-asociacion").disabled = ocupado;

    $("tiempo-asociacion").disabled = ocupado;

    const botones = tablaAsociaciones.querySelectorAll(
        "button[data-editar-asociacion], button[data-estado-asociacion]"
    );

    for (const boton of botones) {

        boton.disabled =
            boton.dataset.permitido !== "true" ||
            ocupado ||
            modoAsociacion !== null;
    }
}

// ========================================
// 7. RENDERIZAR ASOCIACIONES
// ========================================

function renderizarAsociaciones(asociaciones) {

    tablaAsociaciones.replaceChildren();

    for (const asociacion of asociaciones) {

        const fila = tablaAsociaciones.insertRow();

        fila.insertCell().textContent =
            asociacion.nombre_producto;

        fila.insertCell().textContent =
            asociacion.precio_referencia === null
                ? "Sin definir"
                : formatoPrecioAsociaciones.format(
                    Number(asociacion.precio_referencia)
                );

        fila.insertCell().textContent =
            asociacion.tiempo_entrega_dias === null
                ? "Sin definir"
                : asociacion.tiempo_entrega_dias;

        fila.insertCell().appendChild(
            crearEstadoAsociacion(
                asociacion.estado_producto
            )
        );

        fila.insertCell().appendChild(
            crearEstadoAsociacion(
                asociacion.estado
            )
        );

        if (esAdministrador()) {

            const celda = fila.insertCell();

            const botonEditar =
                document.createElement("button");

            botonEditar.type = "button";

            botonEditar.className =
                "btn-mini btn-editar";

            botonEditar.textContent = "Editar";

            botonEditar.dataset.editarAsociacion =
                "true";

            botonEditar.dataset.permitido =
                String(
                    puedeEditarAsociacion(asociacion)
                );

            botonEditar.addEventListener(
                "click",
                () => abrirEdicionAsociacion(asociacion)
            );

            celda.appendChild(botonEditar);

            const botonEstado =
    document.createElement("button");

const activo =
    asociacion.estado === "Activo";

botonEstado.type = "button";

botonEstado.className = activo
    ? "btn-mini btn-desactivar"
    : "btn-mini btn-reactivar";

botonEstado.textContent = activo
    ? "Desactivar"
    : "Reactivar";

botonEstado.dataset.estadoAsociacion =
    "true";

botonEstado.dataset.permitido =
    String(
        puedeCambiarEstadoAsociacion(asociacion)
    );

botonEstado.addEventListener(
    "click",
    () => cambiarEstadoAsociacion(asociacion)
);

celda.appendChild(botonEstado);

        }
    }

    if (asociaciones.length === 0) {

        mostrarFilaAsociaciones(
            "Este proveedor no tiene productos asociados"
        );
    }

    $("contador-asociaciones").textContent =
        `Total de asociaciones: ${asociaciones.length}`;

    actualizarControlesAsociaciones();
}

// ========================================
// 8. CARGAR ASOCIACIONES
// ========================================

async function cargarAsociaciones() {

    if (proveedorAsociaciones === null) {
        return false;
    }

    const consultaActual =
        ++consultaAsociaciones;

    const idProveedor =
        proveedorAsociaciones.id;

    asociacionesCargadas = false;

    asociacionesActuales = [];

    mostrarMensajeAsociaciones("");

    mostrarFilaAsociaciones(
        "Cargando productos asociados..."
    );

    $("contador-asociaciones").textContent = "";

    actualizarControlesAsociaciones();

    try {

        const resultado =
            await solicitarAsociaciones(
                "GET",
                null,
                {
                    id_proveedor: idProveedor
                }
            );

        if (
            consultaActual !== consultaAsociaciones ||
            !dialogoAsociaciones.open
        ) {
            return false;
        }

        if (!Array.isArray(resultado)) {

            throw new Error(
                "Respuesta de asociaciones invalida"
            );
        }

        asociacionesActuales = resultado;

        asociacionesCargadas = true;

        renderizarAsociaciones(resultado);

        return true;

    } catch (error) {

        if (
            consultaActual !== consultaAsociaciones ||
            !dialogoAsociaciones.open
        ) {
            return false;
        }

        mostrarFilaAsociaciones(
            "No fue posible cargar las asociaciones"
        );

        mostrarMensajeAsociaciones(
            error.message,
            true
        );

        return false;

    } finally {

        if (
            consultaActual === consultaAsociaciones &&
            dialogoAsociaciones.open
        ) {

            actualizarControlesAsociaciones();
        }
    }
}

// ========================================
// 9. CARGAR PRODUCTOS DISPONIBLES
// ========================================

async function cargarProductosDisponibles() {

    const resultado =
        await solicitarAsociaciones(
            "GET",
            null,
            {},
            API_PRODUCTOS_ASOCIACIONES
        );

    if (!Array.isArray(resultado.productos)) {

        throw new Error(
            "Respuesta de productos invalida"
        );
    }

    const productos = resultado.productos;

    const estructuraValida = productos.every(
        producto =>
            producto !== null &&
            Number.isInteger(Number(producto.id)) &&
            Number(producto.id) > 0 &&
            typeof producto.nombre === "string" &&
            typeof producto.estado === "string"
    );

    if (!estructuraValida) {

        throw new Error(
            "Revisar estructura de la API de productos"
        );
    }

    const asociados = new Set(
        asociacionesActuales.map(
            asociacion =>
                String(asociacion.id_producto)
        )
    );

    return productos.filter(
        producto =>
            producto.estado === "Activo" &&
            !asociados.has(String(producto.id))
    );
}

// ========================================
// 10. ABRIR FORMULARIO DE CREACION
// ========================================

async function abrirNuevaAsociacion() {

    if (
        !puedeCrearAsociacion() ||
        preparandoAsociacion ||
        guardandoAsociacion ||
        modoAsociacion !== null
    ) {
        return;
    }

    preparandoAsociacion = true;

    mostrarMensajeAsociaciones("");

    actualizarControlesAsociaciones();

    try {

        const productos =
            await cargarProductosDisponibles();

        if (!puedeCrearAsociacion()) {
            return;
        }

        if (productos.length === 0) {

            mostrarMensajeAsociaciones(
                "No hay productos activos disponibles para asociar"
            );

            return;
        }

        const selector = $("producto-asociacion");

        selector.replaceChildren();

        const inicial = document.createElement("option");

        inicial.value = "";

        inicial.textContent =
            "Seleccione un producto activo";

        selector.appendChild(inicial);

        for (const producto of productos) {

            const opcion =
                document.createElement("option");

            opcion.value = String(producto.id);

            opcion.textContent = producto.codigo
                ? `${producto.codigo} - ${producto.nombre}`
                : producto.nombre;

            selector.appendChild(opcion);
        }

        modoAsociacion = "crear";

        productoEnEdicion = null;

        $("titulo-formulario-asociacion")
            .textContent = "Asociar producto";

        $("precio-asociacion").value = "";

        $("tiempo-asociacion").value = "";

        mostrarErrorFormularioAsociacion("");

        $("formulario-asociacion").hidden = false;

    } catch (error) {

        mostrarMensajeAsociaciones(
            error.message,
            true
        );

    } finally {

        preparandoAsociacion = false;

        actualizarControlesAsociaciones();

        if (modoAsociacion === "crear") {

            $("producto-asociacion").focus();
        }
    }
}

// ========================================
// 11. ABRIR FORMULARIO DE EDICION
// ========================================

function abrirEdicionAsociacion(asociacion) {

    if (
        !puedeEditarAsociacion(asociacion) ||
        guardandoAsociacion ||
        preparandoAsociacion ||
        modoAsociacion !== null
    ) {
        return;
    }

    modoAsociacion = "editar";

    productoEnEdicion =
        asociacion.id_producto;

    const selector = $("producto-asociacion");

    selector.replaceChildren();

    const opcion =
        document.createElement("option");

    opcion.value =
        String(asociacion.id_producto);

    opcion.textContent =
        asociacion.nombre_producto;

    selector.appendChild(opcion);

    selector.value =
        String(asociacion.id_producto);

    $("titulo-formulario-asociacion")
        .textContent = "Editar condiciones comerciales";

    $("precio-asociacion").value =
        asociacion.precio_referencia ?? "";

    $("tiempo-asociacion").value =
        asociacion.tiempo_entrega_dias ?? "";

    mostrarMensajeAsociaciones("");

    mostrarErrorFormularioAsociacion("");

    $("formulario-asociacion").hidden = false;

    actualizarControlesAsociaciones();

    $("precio-asociacion").focus();
}

// ========================================
// 12. CERRAR FORMULARIO
// ========================================

function cerrarFormularioAsociacion() {

    if (guardandoAsociacion) {
        return;
    }

    reiniciarFormularioAsociacion();

    actualizarControlesAsociaciones();
}

function reiniciarFormularioAsociacion() {

    modoAsociacion = null;

    productoEnEdicion = null;

    $("formulario-asociacion").reset();

    $("formulario-asociacion").hidden = true;

    $("producto-asociacion").replaceChildren();

    mostrarErrorFormularioAsociacion("");
}

// ========================================
// 13. VALIDAR CAMPOS COMERCIALES
// ========================================

function obtenerDatosAsociacion() {

    const idProducto = Number(
        modoAsociacion === "editar"
            ? productoEnEdicion
            : $("producto-asociacion").value
    );

    const precio =
        $("precio-asociacion").value.trim();

    const tiempo =
        $("tiempo-asociacion").value.trim();

    if (
        !Number.isInteger(idProducto) ||
        idProducto <= 0 ||
        idProducto > 2147483647
    ) {

        throw new Error(
            "Seleccione un producto valido"
        );
    }

    if (
        precio !== "" &&
        !/^\d{1,8}(\.\d{1,2})?$/.test(precio)
    ) {

        throw new Error(
            "El precio debe ser positivo o cero, con maximo dos decimales"
        );
    }

    if (
        tiempo !== "" &&
        (
            !/^\d+$/.test(tiempo) ||
            Number(tiempo) > 2147483647
        )
    ) {

        throw new Error(
            "El tiempo debe ser un entero no negativo dentro del rango permitido"
        );
    }

    return {
        id_producto: idProducto,

        id_proveedor: Number(
            proveedorAsociaciones.id
        ),

        precio_referencia:
            precio === "" ? null : precio,

        tiempo_entrega_dias:
            tiempo === "" ? null : Number(tiempo)
    };
}

// ========================================
// 14. GUARDAR ASOCIACION
// ========================================

async function guardarAsociacion(evento) {

    evento.preventDefault();

    if (
        guardandoAsociacion ||
        preparandoAsociacion ||
        !puedeCrearAsociacion() ||
        !["crear", "editar"].includes(modoAsociacion)
    ) {
        return;
    }

    if (modoAsociacion === "editar") {

        const actual = asociacionesActuales.find(
            asociacion =>
                String(asociacion.id_producto) ===
                String(productoEnEdicion)
        );

        if (
            !actual ||
            !puedeEditarAsociacion(actual)
        ) {

            mostrarErrorFormularioAsociacion(
                "La asociacion no puede editarse"
            );

            return;
        }
    }

    mostrarErrorFormularioAsociacion("");

    let datos;

    try {

        datos = obtenerDatosAsociacion();

    } catch (error) {

        mostrarErrorFormularioAsociacion(
            error.message
        );

        return;
    }

    const metodo =
        modoAsociacion === "crear"
            ? "POST"
            : "PUT";

    guardandoAsociacion = true;

    actualizarControlesAsociaciones();

    try {

        const resultado =
            await solicitarAsociaciones(
                metodo,
                datos
            );

        // La escritura ya fue confirmada.

        reiniciarFormularioAsociacion();

        const actualizado =
            await cargarAsociaciones();

        if (actualizado) {

            mostrarMensajeAsociaciones(
                resultado.mensaje ||
                "Asociacion guardada correctamente"
            );

        } else {

            mostrarMensajeAsociaciones(
                "Los cambios se guardaron, pero no se pudo actualizar la tabla. Cierre y vuelva a abrir el dialogo.",
                true
            );
        }

    } catch (error) {

        mostrarErrorFormularioAsociacion(
            error.message
        );

    } finally {

        guardandoAsociacion = false;

        actualizarControlesAsociaciones();
    }
}

// ========================================
// 15. ABRIR DIALOGO PRINCIPAL
// ========================================

function abrirAsociaciones(proveedor) {

    if (
        !datosCargados ||
        guardandoProveedor ||
        dialogoAsociaciones.open
    ) {
        return;
    }

    proveedorAsociaciones = proveedor;

    asociacionesActuales = [];

    asociacionesCargadas = false;

    reiniciarFormularioAsociacion();

    configurarColumnasAsociaciones();

    $("nombre-proveedor-asociaciones")
        .textContent = proveedor.nombre;

    $("estado-proveedor-asociaciones")
        .textContent =
            `Estado del proveedor: ${proveedor.estado}`;

    dialogoAsociaciones.showModal();

    actualizarControlesAsociaciones();

    cargarAsociaciones();
}

// ========================================
// 16. CERRAR DIALOGO PRINCIPAL
// ========================================

$("cerrar-asociaciones").addEventListener(
    "click",
    () => {

        if (
            !guardandoAsociacion &&
            !preparandoAsociacion
        ) {

            dialogoAsociaciones.close();
        }
    }
);

dialogoAsociaciones.addEventListener(
    "cancel",
    evento => {

        if (
            guardandoAsociacion ||
            preparandoAsociacion
        ) {

            evento.preventDefault();
        }
    }
);

dialogoAsociaciones.addEventListener(
    "close",
    () => {

        consultaAsociaciones++;

        proveedorAsociaciones = null;

        asociacionesActuales = [];

        asociacionesCargadas = false;

        reiniciarFormularioAsociacion();

        tablaAsociaciones.replaceChildren();

        mostrarMensajeAsociaciones("");

        $("contador-asociaciones").textContent = "";
    }
);

// ========================================
// 17. CAMBIAR ESTADO DE ASOCIACION
// ========================================

async function cambiarEstadoAsociacion(asociacion) {

    if (
        guardandoAsociacion ||
        preparandoAsociacion ||
        modoAsociacion !== null ||
        !puedeCambiarEstadoAsociacion(asociacion)
    ) {
        return;
    }

    const activo =
        asociacion.estado === "Activo";

    const accion = activo
        ? "desactivar"
        : "reactivar";

    const confirmado = window.confirm(
        `¿Desea ${accion} la asociacion del producto "${asociacion.nombre_producto}"?`
    );

    if (!confirmado) {
        return;
    }

    const metodo = activo
        ? "DELETE"
        : "PATCH";

    const filtros = {

        id_producto: asociacion.id_producto,

        id_proveedor: proveedorAsociaciones.id
    };

    guardandoAsociacion = true;

    mostrarMensajeAsociaciones("");

    actualizarControlesAsociaciones();

    try {

        const resultado =
            await solicitarAsociaciones(
                metodo,
                null,
                filtros
            );

        // El servidor confirmo la operacion.

        const actualizado =
            await cargarAsociaciones();

        if (actualizado) {

            mostrarMensajeAsociaciones(
                resultado.mensaje ||
                (
                    activo
                        ? "Asociacion desactivada correctamente"
                        : "Asociacion reactivada correctamente"
                )
            );

        } else {

            mostrarMensajeAsociaciones(
                "El estado se guardo, pero no se pudo actualizar la tabla. Cierre y vuelva a abrir el dialogo.",
                true
            );
        }

    } catch (error) {

        mostrarMensajeAsociaciones(
            error.message,
            true
        );

    } finally {

        guardandoAsociacion = false;

        actualizarControlesAsociaciones();
    }
}
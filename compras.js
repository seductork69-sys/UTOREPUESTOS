import { marcarIntencion, montarRecuperacion, reservarIntencion } from "./intentos-operaciones.js?v=polish-001-k";
import { api, ErrorApi } from "./compras-api.js?v=polish-001-k";
import { pendiente, preparar, marcarEnvio, resolverIntento } from "./compras-recepciones.js?v=polish-001-k";
import { hoyEnBogota } from "./fecha-inventario.js?v=polish-001-k";

const $ = id => document.getElementById(id);
const modulo = document.querySelector(".compras");
const empleado = Number(modulo.dataset.empleado);
const administrador = modulo.dataset.administrador === "1";
const estado = $("compras-estado");
const proveedor = $("compras-proveedor");
const filtro = $("compras-filtro-estado");
const tamano = $("compras-por-pagina");
const nueva = $("compras-nueva");
const filas = $("compras-filas");
const listado = $("compras-vista-listado");
const detalle = $("compras-detalle");
const contenido = $("compras-detalle-contenido");
const dialogo = $("compras-dialogo");
const formulario = $("compras-formulario");
const campos = $("compras-dialogo-campos");
const guardar = $("compras-dialogo-guardar");
const cerrar = $("compras-dialogo-cerrar");
const errorDialogo = $("compras-dialogo-error");
const dinero = new Intl.NumberFormat("es-CO", { style: "currency", currency: "COP",
    minimumFractionDigits: 2, maximumFractionDigits: 2 });
const estados = new Set(["PENDIENTE", "CONFIRMADA", "PARCIAL", "RECIBIDA", "CANCELADA"]);
const maximo = 2147483647;
let proveedores = null;
let consultaLista;
let versionProveedores = 0;
let versionDetalle = 0;
let versionHistorial = 0;
let pagina = 1;
let ordenActual = null;
let origenDetalle;
let ocupado = false;
let enviarFormulario;
let verificacionOrden = null;
let altaPendiente = false;

function elemento(tipo, texto, clase) {
    const nodo = document.createElement(tipo);
    if (texto !== undefined) nodo.textContent = texto ?? "—";
    if (clase) nodo.className = clase;
    return nodo;
}

function boton(texto, accion, estilo = "compras-secundario", deshabilitado = false) {
    const nodo = elemento("button", texto, "btn " + estilo);
    nodo.type = "button";
    nodo.disabled = deshabilitado;
    nodo.addEventListener("click", accion);
    return nodo;
}

function aviso(texto) {
    estado.textContent = texto;
}

function mensaje(error) {
    if (error instanceof ErrorApi) return error.message;
    if (error instanceof ErrorFormulario) return error.message;
    return "No se pudo completar la operación.";
}

function informar(error, destino = estado) {
    destino.textContent = mensaje(error);
    if (error?.estado === 401) window.location.replace("login.html");
}

class ErrorFormulario extends Error {}

async function sesion() {
    const { datos } = await api("sesion");
    const rol = administrador ? "Administrador" : "Almacenista";
    if (datos.autenticado !== true || datos.usuario?.id !== empleado || datos.usuario?.rol !== rol ||
        typeof datos.csrf_token !== "string" || !datos.csrf_token) {
        throw new ErrorApi(403, "La identidad de la sesión cambió. Vuelve a iniciar sesión con la cuenta correspondiente.");
    }
    return datos.csrf_token;
}

function fechaLocal() {
    const hoy = new Date();
    return [hoy.getFullYear(), String(hoy.getMonth() + 1).padStart(2, "0"),
        String(hoy.getDate()).padStart(2, "0")].join("-");
}

function fechaValida(valor) {
    if (!/^[1-9]\d{3}-\d{2}-\d{2}$/.test(valor)) {
        throw new ErrorFormulario("Selecciona una fecha válida.");
    }
    return valor;
}

function cantidad(valor, minimo = 1) {
    if (!/^(0|[1-9]\d*)$/.test(valor) || Number(valor) < minimo || Number(valor) > maximo) {
        throw new ErrorFormulario("Ingresa cantidades enteras dentro del rango permitido.");
    }
    return Number(valor);
}

function importe(valor) {
    const cadena = valor.trim().replace(",", ".");
    if (!/^\d{1,8}(\.\d{1,2})?$/.test(cadena)) {
        throw new ErrorFormulario("El precio debe tener hasta ocho dígitos enteros y dos decimales.");
    }
    const [enteros, decimales = ""] = cadena.split(".");
    const centavos = BigInt(enteros) * 100n + BigInt(decimales.padEnd(2, "0"));
    if (centavos === 0n) throw new ErrorFormulario("El precio unitario debe ser mayor que cero.");
    return { cadena: (centavos / 100n) + "." + String(centavos % 100n).padStart(2, "0"), centavos };
}

function linea(id, unidades, precio) {
    const solicitada = cantidad(unidades);
    const { cadena, centavos } = importe(precio);
    const subtotal = BigInt(solicitada) * centavos;
    if (subtotal > 9999999999n) throw new ErrorFormulario("El subtotal supera el máximo admitido por línea.");
    return { datos: { id_producto: id, cantidad_solicitada: solicitada, precio_unitario: cadena }, subtotal };
}

function etiqueta(valor) {
    return elemento("span", valor, "compras-estado-etiqueta " +
        (estados.has(valor) ? "compras-estado-" + valor.toLowerCase() : ""));
}

function celda(fila, valor) {
    const td = fila.insertCell();
    if (valor instanceof Node) td.append(valor);
    else td.textContent = valor ?? "—";
    return td;
}

function tabla(titulos, registros, nombre) {
    const area = elemento("div", undefined, "envoltorio");
    area.tabIndex = 0;
    area.setAttribute("role", "region");
    area.setAttribute("aria-label", nombre);
    const t = elemento("table", undefined, "tabla-inv");
    const cabeza = t.createTHead().insertRow();
    for (const titulo of titulos) {
        const th = elemento("th", titulo);
        th.scope = "col";
        cabeza.append(th);
    }
    const cuerpo = t.createTBody();
    for (const registro of registros) {
        const fila = cuerpo.insertRow();
        for (const valor of registro) celda(fila, valor);
    }
    area.append(t);
    return area;
}

function opcion(valor, texto) {
    const nodo = elemento("option", texto);
    nodo.value = valor;
    return nodo;
}

function desdeProveedor(item) {
    return item.nombre + (item.estado === "Activo" ? "" : " (inactivo)");
}

async function cargarProveedores() {
    const version = ++versionProveedores;
    try {
        const { datos } = await api("proveedores");
        if (version !== versionProveedores) return;
        if (!Array.isArray(datos.proveedores)) throw new ErrorApi(0, "El catálogo de proveedores es ilegible.");
        proveedores = datos.proveedores.map(item => ({ ...item, id: Number(item.id) }));
        const seleccionado = proveedor.value;
        proveedor.replaceChildren(opcion("", "Todos"), ...proveedores.map(item => opcion(item.id, desdeProveedor(item))));
        if (proveedores.some(item => String(item.id) === seleccionado)) proveedor.value = seleccionado;
        proveedor.disabled = false;
        $("compras-filtros-aviso").textContent = administrador && !proveedores.some(item => item.estado === "Activo")
            ? "Para crear una orden se necesita un proveedor activo. Los inactivos siguen disponibles en el filtro."
            : "";
        actualizarNueva();
    } catch (error) {
        if (version !== versionProveedores) return;
        informar(error, $("compras-filtros-aviso"));
    }
}

function actualizarNueva() {
    if (!nueva) return;
    nueva.disabled = ocupado || altaPendiente || Boolean(verificacionOrden) || ordenActual !== null ||
        !proveedores || !proveedores.some(item => item.estado === "Activo");
    nueva.title = proveedores && !proveedores.some(item => item.estado === "Activo")
        ? "Se necesita un proveedor activo para crear una orden." : "";
}

function filaEstado(texto) {
    filas.replaceChildren();
    celda(filas.insertRow(), texto).colSpan = 8;
}

function paginacionValida(meta) {
    return meta && ["pagina", "por_pagina", "total_registros", "total_paginas"]
        .every(campo => Number.isInteger(meta[campo]) && meta[campo] >= 0) &&
        meta.pagina > 0 && meta.por_pagina > 0;
}

async function cargarLista(destino = pagina) {
    consultaLista?.abort();
    const abort = new AbortController();
    consultaLista = abort;
    const query = { pagina: destino, por_pagina: tamano.value };
    if (proveedor.value) query.id_proveedor = proveedor.value;
    if (filtro.value) query.estado = filtro.value;
    if (!ordenActual && !dialogo.open) aviso("Cargando órdenes…");
    filas.setAttribute("aria-busy", "true");
    $("compras-anterior").disabled = $("compras-siguiente").disabled = true;
    filaEstado("Cargando órdenes…");
    for (const id of ["compras-total", "compras-visibles", "compras-paginas", "compras-pagina"]) $(id).textContent = "—";
    try {
        const { datos } = await api("compras", { consulta: query, signal: abort.signal });
        if (consultaLista !== abort) return false;
        const meta = datos.paginacion;
        if (!paginacionValida(meta) || !Array.isArray(datos.compras)) throw new ErrorApi(0, "El listado recibido es ilegible.");
        if (meta.pagina > Math.max(1, meta.total_paginas)) return cargarLista(Math.max(1, meta.total_paginas));
        pagina = meta.pagina;
        $("compras-total").textContent = meta.total_registros;
        $("compras-visibles").textContent = datos.compras.length;
        $("compras-paginas").textContent = meta.total_paginas ? pagina + " / " + meta.total_paginas : "— / 0";
        $("compras-pagina").textContent = meta.total_paginas ? "Página " + pagina + " de " + meta.total_paginas : "Sin páginas";
        $("compras-anterior").disabled = pagina <= 1;
        $("compras-siguiente").disabled = pagina >= meta.total_paginas;
        filas.replaceChildren();
        for (const item of datos.compras) {
            const row = filas.insertRow();
            const ver = boton("Ver orden", evento => {
                origenDetalle = evento.currentTarget;
                abrirDetalle(item.id_compra);
            });
            ver.dataset.orden = item.id_compra;
            ver.setAttribute("aria-label", "Ver orden " + item.id_compra);
            for (const valor of ["#" + item.id_compra, item.nombre_proveedor, item.fecha, etiqueta(item.estado),
                item.nombre_creador, item.total_detalles, dinero.format(item.total), ver]) celda(row, valor);
        }
        if (!datos.compras.length) filaEstado("No hay órdenes para los filtros aplicados.");
        if (!ordenActual && !dialogo.open) {
            aviso(verificacionOrden ? "Revisa las órdenes consultadas antes de volver a enviar una escritura." :
                datos.compras.length ? "" : "No se encontraron órdenes.");
        }
        return true;
    } catch (error) {
        if (consultaLista !== abort) return false;
        filaEstado("No se pudieron consultar las órdenes.");
        informar(error);
        return false;
    } finally {
        if (consultaLista === abort) filas.setAttribute("aria-busy", "false");
    }
}

function renderReconciliacion() {
    const zona = $("compras-reconciliacion");
    zona.replaceChildren();
    if (!verificacionOrden) return;
    zona.append(elemento("p", "No se confirmó la respuesta de una escritura. Consulta el estado actual y comprueba el resultado antes de repetirla."));
    zona.append(boton("Consultar para revisar", async evento => {
        const control = evento.currentTarget;
        control.disabled = true;
        const registro = verificacionOrden;
        let leido;
        if (registro.orden) {
            leido = await abrirDetalle(registro.orden);
        } else {
            if (ordenActual) volver();
            proveedor.value = registro.proveedor || "";
            filtro.value = "";
            leido = await cargarLista(1);
        }
        if (verificacionOrden !== registro) return;
        control.disabled = false;
        if (leido && !zona.querySelector(".compras-revisado")) {
            const continuar = boton("Ya revisé el resultado", async () => {
                verificacionOrden = null;
                renderReconciliacion();
                if (ordenActual) await abrirDetalle(ordenActual);
                else {
                    actualizarNueva();
                    aviso("");
                }
            });
            continuar.classList.add("compras-revisado");
            zona.append(continuar);
        }
    }));
}

function campo(etiquetaCampo, control) {
    const nodo = elemento("label", undefined, "compras-campo");
    nodo.append(elemento("span", etiquetaCampo), control);
    return nodo;
}

function input(tipo, valor = "") {
    const nodo = elemento("input");
    nodo.type = tipo;
    nodo.value = valor;
    nodo.required = true;
    return nodo;
}

function campoCantidad(valor = "", minimo = 1) {
    const nodo = input("number", valor);
    nodo.min = minimo;
    nodo.max = maximo;
    nodo.step = 1;
    return nodo;
}

function campoPrecio(valor = "") {
    const nodo = input("text", valor);
    nodo.inputMode = "decimal";
    nodo.maxLength = 12;
    return nodo;
}

function abrirFormulario(titulo, contenidoFormulario, texto, enviar) {
    if (ocupado || dialogo.open) return;
    $("compras-dialogo-titulo").textContent = titulo;
    campos.replaceChildren(contenidoFormulario);
    errorDialogo.textContent = "";
    guardar.textContent = texto;
    guardar.disabled = false;
    cerrar.disabled = false;
    enviarFormulario = enviar;
    dialogo.showModal();
}

formulario.addEventListener("submit", async evento => {
    evento.preventDefault();
    if (ocupado || !enviarFormulario) return;
    ocupado = true;
    guardar.disabled = cerrar.disabled = true;
    errorDialogo.textContent = "";
    actualizarNueva();
    try {
        await enviarFormulario();
    } catch (error) {
        informar(error, errorDialogo);
    } finally {
        ocupado = false;
        guardar.disabled = cerrar.disabled = false;
        actualizarNueva();
    }
});
cerrar.addEventListener("click", () => dialogo.close());
dialogo.addEventListener("cancel", evento => { if (ocupado) evento.preventDefault(); });
dialogo.addEventListener("close", () => { enviarFormulario = null; campos.replaceChildren(); });

async function escribirOrden(ruta, metodo, datos) {
    if (!administrador || verificacionOrden) throw new ErrorFormulario("Revisa la operación anterior antes de continuar.");
    const csrf = await sesion();
    const orden = datos.id_compra || null;
    const intento = ruta === "compras" && metodo === "POST" ? await reservarIntencion(empleado, "orden", datos) : null;
    let envios = 0;
    try {
        if (intento) {
            envios = await marcarIntencion(intento);
            if (!envios) throw new ErrorFormulario("El intento ya no está disponible.");
        }
        const respuesta = await api(ruta, { metodo, cuerpo: JSON.stringify(intento?.cuerpo ?? datos), csrf });
        const esperado = metodo === "POST" ? 201 : 200;
        const result = respuesta.datos;
        if ((respuesta.estado !== esperado && !(intento && respuesta.estado === 200 && result.reutilizada === true)) || !Number.isInteger(result.id_compra) || result.id_compra < 1 ||
            (orden && result.id_compra !== orden) ||
            (ruta === "detalles_compra" && (!Number.isInteger(result.id_detalle_compra) ||
                (datos.id_detalle_compra && result.id_detalle_compra !== datos.id_detalle_compra))) ||
            (ruta === "detalles_compra" && metodo === "PUT" && typeof result.modificado !== "boolean") ||
            (ruta === "compras" && metodo === "PUT" &&
                (result.estado !== "PENDIENTE" || typeof result.modificada !== "boolean")) ||
            (metodo === "DELETE" && result.eliminado !== true) ||
            (metodo === "PATCH" && result.estado !== (datos.accion === "confirmar" ? "CONFIRMADA" : "CANCELADA")) ||
            (ruta === "compras" && metodo === "POST" && result.estado !== "PENDIENTE")) {
            throw new ErrorApi(0, "La respuesta no identifica el resultado de la escritura.", true);
        }
        if (intento) await marcarIntencion(intento, true).catch(() => {});
        await actualizarIntentosOrden();
        dialogo.close();
        const actualizado = await abrirDetalle(result.id_compra);
        if (ordenActual === result.id_compra) aviso(actualizado ? "Orden actualizada." :
            "La escritura se confirmó. No se pudo actualizar el detalle; vuelve a consultarlo.");
    } catch (error) {
        if (intento) {
            const definitivo = !error.incierto && [400, 403, 404, 409, 413, 415].includes(error.estado);
            if (definitivo && envios === 1) await marcarIntencion(intento, true, true).catch(() => {});
            await actualizarIntentosOrden();
            if (error.incierto) {
                dialogo.close();
                aviso("La creación pudo haberse realizado. Consulta el intento conservado.");
                return;
            }
            throw error;
        }
        if (error.incierto) {
            verificacionOrden = { orden, proveedor: datos.id_proveedor };
            dialogo.close();
            renderReconciliacion();
            if (orden) await abrirDetalle(orden);
            aviso("La escritura pudo haberse realizado. Revisa el resultado antes de repetirla.");
            return;
        }
        if ([404, 409].includes(error.estado) && orden) await abrirDetalle(orden);
        throw error;
    }
}

function seleccionarProveedor(actual) {
    const control = elemento("select");
    control.required = true;
    control.append(opcion("", "Selecciona un proveedor"));
    const opciones = (proveedores || []).filter(item => item.estado === "Activo" || item.id === actual?.id_proveedor);
    for (const item of opciones) control.append(opcion(item.id, desdeProveedor(item)));
    if (actual && !opciones.some(item => item.id === actual.id_proveedor)) {
        control.append(opcion(actual.id_proveedor, actual.nombre_proveedor));
    }
    if (actual) control.value = actual.id_proveedor;
    return control;
}

async function asociaciones(id) {
    const { datos } = await api("productos_proveedores", { consulta: { id_proveedor: id } });
    if (!Array.isArray(datos)) throw new ErrorApi(0, "El catálogo de productos asociados es ilegible.");
    return datos.filter(item => item.estado === "Activo" && item.estado_producto === "Activo" &&
        item.estado_proveedor === "Activo").map(item => ({ ...item, id_producto: Number(item.id_producto) }));
}

function selectorProducto(productos) {
    const control = elemento("select");
    control.required = true;
    control.append(opcion("", "Selecciona un producto"), ...productos.map(item =>
        opcion(item.id_producto, item.codigo_producto + " · " + item.nombre_producto)));
    return control;
}

function precioReferencia(control, obtener, precio) {
    const texto = elemento("span", "Precio de referencia: —");
    const usar = boton("Usar referencia", () => {
        precio.value = String(obtener(control.value).precio_referencia);
        precio.dispatchEvent(new Event("input"));
    }, "compras-secundario", true);
    const actualizar = () => {
        const referencia = obtener(control.value)?.precio_referencia;
        texto.textContent = "Precio de referencia: " +
            (referencia == null ? "—" : dinero.format(referencia));
        usar.disabled = referencia == null || Number(referencia) <= 0;
    };
    control.addEventListener("change", actualizar);
    actualizar();
    const zona = elemento("div", undefined, "compras-controles");
    zona.append(texto, usar);
    return zona;
}

function creador() {
    if (!administrador || verificacionOrden) return;
    const zona = elemento("div", undefined, "compras-formularios");
    const prov = seleccionarProveedor();
    const fecha = input("date", fechaLocal());
    const controles = elemento("div", undefined, "compras-campos");
    const renglones = elemento("div");
    const observacion = elemento("p");
    const total = elemento("p", "Total informativo: " + dinero.format(0));
    const entradas = [];
    let catalogo = [];
    let version = 0;

    function actualizarTotal() {
        let suma = 0n;
        try {
            for (const fila of entradas) suma += linea(fila.producto.value, fila.unidades.value, fila.precio.value).subtotal;
            total.textContent = "Total informativo: " + dinero.format(Number(suma) / 100);
        } catch {
            total.textContent = "Total informativo: completa cantidades y precios válidos.";
        }
    }

    const agregar = boton("Añadir línea al borrador", () => {
        const fila = elemento("fieldset", undefined, "compras-editor-linea");
        const producto = selectorProducto(catalogo);
        const unidades = campoCantidad("1");
        const precio = campoPrecio();
        const entrada = { producto, unidades, precio };
        const res = elemento("p", "Subtotal informativo: —");
        const refrescar = () => {
            try { res.textContent = "Subtotal informativo: " + dinero.format(Number(linea(producto.value, unidades.value, precio.value).subtotal) / 100); }
            catch { res.textContent = "Subtotal informativo: —"; }
            actualizarTotal();
        };
        fila.addEventListener("input", refrescar);
        fila.append(elemento("legend", "Línea de orden"), campo("Producto", producto),
            campo("Cantidad solicitada", unidades), campo("Precio unitario", precio),
            precioReferencia(producto, id => catalogo.find(item => String(item.id_producto) === id), precio), res,
            boton("Quitar línea", () => {
                entradas.splice(entradas.indexOf(entrada), 1);
                fila.remove();
                actualizarTotal();
                agregar.focus();
            }));
        entradas.push(entrada);
        renglones.append(fila);
        actualizarTotal();
        producto.focus();
    }, "compras-secundario", true);

    prov.addEventListener("change", async () => {
        const previo = prov.dataset.proveedor || "";
        if (entradas.length && !window.confirm("Cambiar proveedor quitará las líneas ingresadas en este borrador. ¿Continuar?")) {
            prov.value = previo;
            return;
        }
        prov.dataset.proveedor = prov.value;
        renglones.replaceChildren();
        entradas.length = 0;
        actualizarTotal();
        catalogo = [];
        agregar.disabled = true;
        const solicitud = ++version;
        observacion.textContent = prov.value ? "Consultando productos asociados…" : "";
        if (!prov.value) return;
        try {
            const productos = await asociaciones(prov.value);
            if (solicitud !== version) return;
            catalogo = productos;
            agregar.disabled = !catalogo.length;
            observacion.textContent = catalogo.length ? "" : "El proveedor no tiene productos activos asociados. Puedes guardar un borrador vacío.";
        } catch (error) {
            if (solicitud === version) informar(error, observacion);
        }
    });
    controles.append(campo("Proveedor activo", prov), campo("Fecha de la orden", fecha));
    zona.append(controles, observacion, agregar, renglones, total);
    abrirFormulario("Nueva orden", zona, "Guardar orden pendiente", async () => {
        const vistos = new Set();
        const detalles = entradas.map(fila => {
            const id = Number(fila.producto.value);
            if (!catalogo.some(item => item.id_producto === id)) throw new ErrorFormulario("Selecciona un producto elegible.");
            if (vistos.has(id)) throw new ErrorFormulario("Un producto aparece más de una vez.");
            vistos.add(id);
            return linea(id, fila.unidades.value, fila.precio.value).datos;
        });
        if (!proveedores.some(item => item.estado === "Activo" && String(item.id) === prov.value)) {
            throw new ErrorFormulario("Selecciona un proveedor activo.");
        }
        await escribirOrden("compras", "POST", { id_proveedor: Number(prov.value), fecha: fechaValida(fecha.value), detalles });
    });
}

function editarCabecera(orden) {
    const prov = seleccionarProveedor(orden);
    const fecha = input("date", orden.fecha);
    const zona = elemento("div", undefined, "compras-campos");
    zona.append(campo("Proveedor", prov), campo("Fecha de la orden", fecha));
    abrirFormulario("Editar cabecera", zona, "Guardar cambios", () =>
        escribirOrden("compras", "PUT", { id_compra: orden.id_compra, id_proveedor: Number(prov.value), fecha: fechaValida(fecha.value) }));
}

async function editarLinea(orden, detalles, item) {
    if (ocupado || dialogo.open) return;
    const id = orden.id_compra;
    const version = versionDetalle;
    let productos = [];
    if (!item) {
        aviso("Consultando productos asociados…");
        try {
            productos = (await asociaciones(orden.id_proveedor)).filter(producto =>
                !detalles.some(det => det.id_producto === producto.id_producto));
        } catch (error) {
            if (version === versionDetalle) informar(error);
            return;
        }
        if (version !== versionDetalle) return;
        if (!productos.length) {
            aviso("No hay productos asociados elegibles para agregar.");
            return;
        }
        aviso("");
    }
    const producto = item ? null : selectorProducto(productos);
    const unidades = campoCantidad(item?.cantidad_solicitada ?? "1");
    const precio = campoPrecio(item?.precio_unitario ?? "");
    const zona = elemento("div", undefined, "compras-campos");
    const subtotal = elemento("p");
    const calcular = () => {
        try { subtotal.textContent = "Subtotal informativo: " + dinero.format(Number(linea(0, unidades.value, precio.value).subtotal) / 100); }
        catch { subtotal.textContent = "Subtotal informativo: —"; }
    };
    if (item) zona.append(elemento("p", item.codigo_producto + " · " + item.nombre_producto));
    else zona.append(campo("Producto", producto),
        precioReferencia(producto, valor => productos.find(datos => String(datos.id_producto) === valor), precio));
    zona.append(campo("Cantidad solicitada", unidades), campo("Precio unitario", precio), subtotal);
    zona.addEventListener("input", calcular);
    calcular();
    abrirFormulario(item ? "Editar línea" : "Agregar línea", zona, "Guardar línea", () => {
        const datos = linea(item?.id_producto ?? Number(producto.value), unidades.value, precio.value).datos;
        if (item) {
            return escribirOrden("detalles_compra", "PUT", { id_compra: id, id_detalle_compra: item.id_detalle_compra,
                cantidad_solicitada: datos.cantidad_solicitada, precio_unitario: datos.precio_unitario });
        }
        return escribirOrden("detalles_compra", "POST", { id_compra: id, ...datos });
    });
}

function confirmar(titulo, explicacion, etiquetaBoton, accion) {
    abrirFormulario(titulo, elemento("p", explicacion), etiquetaBoton, accion);
}

async function abrirDetalle(id) {
    if (!Number.isInteger(id) || id < 1) return false;
    const version = ++versionDetalle;
    ++versionHistorial;
    ordenActual = id;
    listado.hidden = true;
    detalle.hidden = false;
    actualizarNueva();
    $("compras-detalle-titulo").textContent = "Orden #" + id;
    if (!dialogo.open) $("compras-detalle-titulo").focus();
    contenido.replaceChildren(elemento("p", "Cargando detalle…"));
    aviso("");
    try {
        const { datos } = await api("compras", { consulta: { id } });
        if (version !== versionDetalle) return false;
        if (datos.compra?.id_compra !== id || !Array.isArray(datos.detalles)) throw new ErrorApi(0, "El detalle recibido es ilegible.");
        renderDetalle(datos.compra, datos.detalles, version);
        return true;
    } catch (error) {
        if (version !== versionDetalle) return false;
        contenido.replaceChildren(boton("Volver a consultar", () => abrirDetalle(id)));
        informar(error);
        return false;
    }
}


function mostrarConciliacion(orden, contenedor, version) {
    if (!administrador) return;

    const zona = elemento("section", undefined, "compras-bloque");
    zona.append(elemento("h3", "Conciliación administrativa"));
    const resultado = elemento("div");
    resultado.setAttribute("aria-live", "polite");
    zona.append(boton("Consultar expedientes", consultar), resultado);
    contenedor.append(zona);

    async function consultar(evento) {
        const control = evento?.currentTarget;
        if (control) control.disabled = true;
        resultado.textContent = "Consultando expedientes…";
        try {
            const { datos } = await api("expedientes_recepcion", { consulta: { id_compra: orden } });
            if (version !== versionDetalle) return;
            if (!Array.isArray(datos.expedientes)) throw new ErrorFormulario("Respuesta de expedientes inválida.");
            const nombres = {
                confirmada: "Confirmada",
                indeterminada: "Resultado indeterminado",
                informacion_insuficiente: "Información insuficiente",
                cerrada_sin_ejecucion: "Cerrada sin ejecución"
            };
            const elementos = datos.expedientes.map(expediente => {
                const fila = elemento("div", undefined, "compras-controles");
                const recepcion = expediente.id_recepcion ? " · Recepción #" + expediente.id_recepcion : "";
                fila.append(elemento("p", "Expediente #" + expediente.id_expediente + " · " +
                    (nombres[expediente.estado] || "Información insuficiente") + recepcion));
                fila.append(boton("Anotar revisión", async eventoRevision => {
                    const controlRevision = eventoRevision.currentTarget;
                    const motivo = window.prompt("Indica el motivo de la revisión. Esta acción solo registra una anotación.");
                    if (motivo === null || motivo.trim() === "") return;
                    controlRevision.disabled = true;
                    try {
                        const csrf = await sesion();
                        await api("expedientes_recepcion", { metodo: "PATCH", csrf,
                            cuerpo: JSON.stringify({ id_expediente: expediente.id_expediente, motivo }) });
                        aviso("La revisión administrativa se registró.");
                    } catch (error) {
                        informar(error);
                    } finally {
                        controlRevision.disabled = false;
                    }
                }));
                if (expediente.estado === "indeterminada") {
                    fila.append(boton("Cerrar sin ejecución", async eventoCierre => {
                        const accion = eventoCierre.currentTarget;
                        const motivo = window.prompt("Indica por qué se debe cerrar esta intención.");
                        if (!motivo?.trim()) return;
                        const evidencia = window.prompt("Indica la referencia o descripción de la evidencia que vincula el expediente con la intención.");
                        if (!evidencia?.trim() || !window.confirm(
                            "Si la recepción todavía no se registró, este expediente quedará cerrado y la misma intención no podrá ejecutarse. ¿Continuar?")) return;
                        accion.disabled = true;
                        try {
                            const { datos: cierre } = await api("expedientes_recepcion", {
                                metodo: "PATCH", csrf: await sesion(),
                                cuerpo: JSON.stringify({ accion: "cerrar", id_expediente: expediente.id_expediente, motivo, evidencia })
                            });
                            if (cierre.estado === "confirmada") {
                                aviso("La recepción #" + cierre.id_recepcion + " ya estaba confirmada.");
                            } else if (cierre.estado === "cerrada_sin_ejecucion") {
                                aviso("La intención quedó cerrada sin ejecución.");
                            } else {
                                throw new ErrorFormulario("No se pudo verificar el cierre del expediente.");
                            }
                            await consultar();
                        } catch (error) {
                            informar(error);
                        } finally {
                            accion.disabled = false;
                        }
                    }));
                }

                return fila;
            });
            resultado.replaceChildren(...(elementos.length ? elementos :
                [elemento("p", "No hay expedientes visibles. Este resultado no determina si una recepción se registró.")]));
        } catch (error) {
            if (version === versionDetalle) informar(error, resultado);
        } finally {
            if (control) control.disabled = false;
        }
    }
}

function renderDetalle(orden, detalles, version) {
    const tarjetas = elemento("div", undefined, "compras-ficha");
    tarjetas.append(etiqueta(orden.estado), elemento("span", orden.nombre_proveedor),
        elemento("span", orden.fecha), elemento("span", "Creada por " + orden.nombre_creador),
        elemento("strong", "Total: " + dinero.format(orden.total)));
    const acciones = elemento("div", undefined, "compras-controles");
    const editable = administrador && !verificacionOrden && orden.estado === "PENDIENTE";
    const id = orden.id_compra;
    if (editable) {
        acciones.append(boton("Editar cabecera", () => editarCabecera(orden)),
            boton("Agregar línea", () => editarLinea(orden, detalles)),
            boton("Confirmar orden", () => confirmar("Confirmar orden #" + id,
                "La orden quedará disponible para recibir mercancía.", "Confirmar orden",
                () => escribirOrden("compras", "PATCH", { id_compra: id, accion: "confirmar" })),
            "btn-agregar", !detalles.length));
    }
    const habilitaCancelar = administrador && !verificacionOrden && ["PENDIENTE", "CONFIRMADA"].includes(orden.estado);
    const cancelar = habilitaCancelar ? boton("Cancelar orden", () =>
        confirmar("Cancelar orden #" + id, "La cancelación es definitiva.", "Cancelar orden",
            () => escribirOrden("compras", "PATCH", { id_compra: id, accion: "cancelar" })), "compras-peligro", true) : null;
    if (cancelar) {
        cancelar.title = "Verificando si la orden tiene recepciones.";
        acciones.append(cancelar);
    }

    const columnas = ["Producto", "Solicitada", "Aceptada", "Pendiente", "Precio", "Subtotal"];
    if (editable) columnas.push("Acciones");
    const registros = detalles.map(item => {
        const fila = [item.codigo_producto + " · " + item.nombre_producto, item.cantidad_solicitada,
            item.cantidad_aceptada, item.cantidad_pendiente, dinero.format(item.precio_unitario), dinero.format(item.subtotal)];
        if (editable) {
            const zona = elemento("div", undefined, "compras-controles");
            zona.append(boton("Editar", () => editarLinea(orden, detalles, item)),
                boton("Quitar", () => confirmar("Quitar línea", "Quitar " + item.nombre_producto + " de la orden.", "Quitar línea",
                    () => escribirOrden("detalles_compra", "DELETE", { id_compra: id, id_detalle_compra: item.id_detalle_compra })),
                "compras-peligro"));
            fila.push(zona);
        }
        return fila;
    });

    const recepcion = elemento("div", undefined, "compras-controles");
    const historial = elemento("section", undefined, "compras-bloque");
    historial.append(elemento("h3", "Historial de recepciones"));
    const resultados = elemento("div");
    resultados.setAttribute("aria-live", "polite");
    historial.append(resultados);
    contenido.replaceChildren(tarjetas, acciones, recepcion, elemento("h3", "Líneas de orden"),
        detalles.length ? tabla(columnas, registros, "Líneas de orden") : elemento("p", "Esta orden no tiene líneas."), historial);
    cargarHistorial(id, resultados, cancelar, version);
    controlesRecepcion(orden, detalles, recepcion, version);
    mostrarConciliacion(orden.id_compra, contenido, version);
}

async function cargarHistorial(id, zona, cancelar, version, paginaHistorial = 1) {
    const solicitud = ++versionHistorial;
    zona.replaceChildren(elemento("p", "Cargando recepciones…"));
    try {
        const { datos } = await api("recepciones", { consulta: { id_compra: id, pagina: paginaHistorial, por_pagina: 10 } });
        if (version !== versionDetalle || solicitud !== versionHistorial) return;
        const meta = datos.paginacion;
        if (!paginacionValida(meta) || !Array.isArray(datos.recepciones)) throw new ErrorApi(0, "El historial recibido es ilegible.");
        if (cancelar) {
            cancelar.disabled = meta.total_registros > 0;
            cancelar.title = cancelar.disabled ? "La orden ya tiene recepciones." : "";
        }
        zona.replaceChildren();
        if (!datos.recepciones.length) {
            zona.append(elemento("p", "Aún no hay recepciones registradas."));
            return;
        }
        const filas = datos.recepciones.map(item => ["#" + item.id_recepcion, item.fecha, item.nombre_responsable,
            item.observacion ?? "Sin observación", item.total_detalles,
            boton("Ver recepción", () => verRecepcion(item.id_recepcion, id, version, zona, cancelar, paginaHistorial))]);
        zona.append(tabla(["Recepción", "Fecha", "Responsable", "Observación", "Líneas", "Acciones"], filas,
            "Recepciones de la orden"));
        const paginas = elemento("div", undefined, "compras-paginacion");
        paginas.append(boton("Anterior", () => cargarHistorial(id, zona, cancelar, version, paginaHistorial - 1),
            "compras-secundario", paginaHistorial <= 1),
        elemento("span", "Página " + meta.pagina + " de " + meta.total_paginas),
        boton("Siguiente", () => cargarHistorial(id, zona, cancelar, version, paginaHistorial + 1),
            "compras-secundario", paginaHistorial >= meta.total_paginas));
        zona.append(paginas);
    } catch (error) {
        if (version !== versionDetalle || solicitud !== versionHistorial) return;
        const texto = elemento("p");
        zona.replaceChildren(texto, boton("Consultar historial", () => cargarHistorial(id, zona, cancelar, version, paginaHistorial)));
        informar(error, texto);
    }
}

async function verRecepcion(id, orden, version, zona, cancelar, paginaHistorial) {
    const solicitud = ++versionHistorial;
    const volverHistorial = boton("Volver al historial", () => cargarHistorial(orden, zona, cancelar, version, paginaHistorial));
    const titulo = elemento("h4", "Recepción #" + id);
    titulo.tabIndex = -1;
    const cuerpo = elemento("div");
    zona.replaceChildren(volverHistorial, titulo, cuerpo);
    titulo.focus();
    cuerpo.textContent = "Cargando recepción…";
    try {
        const { datos } = await api("recepciones", { consulta: { id } });
        if (version !== versionDetalle || solicitud !== versionHistorial) return;
        const cabecera = datos.recepcion;
        if (cabecera?.id_recepcion !== id || cabecera.id_compra !== orden || !Array.isArray(datos.detalles)) {
            throw new ErrorApi(0, "La recepción recibida es ilegible.");
        }
        const filas = datos.detalles.map(item => [item.codigo_producto + " · " + item.nombre_producto,
            item.cantidad_recibida, item.cantidad_aceptada, item.cantidad_rechazada, dinero.format(item.precio_unitario),
            item.id_lote ?? "Sin lote · rechazo total", item.id_inventario ?? "Sin inventario asociado"]);
        cuerpo.replaceChildren(elemento("p", cabecera.fecha + " · " + cabecera.nombre_responsable),
            elemento("p", cabecera.observacion ?? "Sin observación"),
            tabla(["Producto", "Recibida", "Aceptada", "Rechazada", "Precio pactado", "Lote", "Inventario"],
                filas, "Detalle de recepción"));
    } catch (error) {
        if (version === versionDetalle && solicitud === versionHistorial) informar(error, cuerpo);
    }
}

async function controlesRecepcion(orden, detalles, zona, version) {
    const elegible = ["CONFIRMADA", "PARCIAL"].includes(orden.estado);
    zona.replaceChildren(elemento("span", "Comprobando intentos de recepción…"));
    try {
        const intento = await pendiente(orden.id_compra);
        if (version !== versionDetalle) return;
        zona.replaceChildren();
        if (intento) {
            if (intento.empleado !== empleado) {
                zona.append(elemento("p", "Hay una recepción pendiente en este navegador. Solo puede recuperarla quien inició el envío."));
                return;
            }
            zona.append(elemento("p", "Hay una recepción pendiente de verificar."),
                boton("Recuperar recepción", () => confirmar("Recuperar recepción de la orden #" + orden.id_compra,
                    "Se consultará el estado actual y se reenviarán los datos originales del intento.",
                    "Recuperar recepción", () => enviarRecepcion(intento, true)), "btn-agregar"));
        } else if (elegible) {
            if (!globalThis.crypto?.randomUUID) {
                zona.append(elemento("p", "El navegador no permite generar una clave segura para una nueva recepción."));
                return;
            }
            zona.append(boton("Registrar recepción", () => formularioRecepcion(orden, detalles), "btn-agregar"));
        }
    } catch {
        if (version === versionDetalle) zona.replaceChildren(elemento("p",
            "El almacenamiento de recuperación no está disponible. El registro de recepciones está deshabilitado."));
    }
}

async function formularioRecepcion(orden, detalles) {
    if (ocupado || dialogo.open) return;
    const version = versionDetalle;
    aviso("Consultando configuración de inventario…");
    let inventarios = null;
    try {
        const { datos } = await api("inventarios");
        if (Array.isArray(datos.productos)) {
            inventarios = new Set(datos.productos.filter(item => item.id_inventario != null)
                .map(item => Number(item.id_producto)));
        }
    } catch (error) {
        if (version !== versionDetalle) return;
        if (error.estado === 401) {
            informar(error);
            return;
        }
    }
    if (version !== versionDetalle || dialogo.open) return;
    aviso("");
    const zona = elemento("div", undefined, "compras-formularios");
    const fecha = input("date", hoyEnBogota());
    fecha.max = fecha.value;
    const observacion = elemento("textarea");
    observacion.rows = 2;
    zona.append(campo("Fecha de recepción", fecha), campo("Observación (opcional)", observacion));
    if (!inventarios) zona.append(elemento("p", "No se pudo verificar el inventario. Puedes registrar rechazos; actualiza para habilitar aceptación."));
    const entradas = detalles.filter(item => item.cantidad_pendiente > 0).map(item => {
        const grupo = elemento("fieldset", undefined, "compras-editor-linea");
        const incluir = elemento("input");
        incluir.type = "checkbox";
        const recibida = campoCantidad();
        recibida.max = item.cantidad_pendiente;
        const tieneInventario = inventarios?.has(item.id_producto);
        const aceptada = campoCantidad("0", 0);
        aceptada.max = tieneInventario ? item.cantidad_pendiente : 0;
        const rechazada = elemento("output", "0");
        const cantidades = elemento("div", undefined, "compras-campos");
        const alternar = () => {
            recibida.disabled = !incluir.checked;
            aceptada.disabled = !incluir.checked || !tieneInventario;
            rechazada.textContent = incluir.checked && recibida.value
                ? String(Math.max(0, Number(recibida.value) - Number(aceptada.value))) : "0";
        };
        incluir.addEventListener("change", alternar);
        grupo.addEventListener("input", alternar);
        cantidades.append(campo("Recibida", recibida), campo("Aceptada", aceptada), campo("Rechazada", rechazada));
        grupo.append(elemento("legend", item.codigo_producto + " · " + item.nombre_producto),
            elemento("p", "Solicitada: " + item.cantidad_solicitada + " · Aceptada acumulada: " +
                item.cantidad_aceptada + " · Pendiente: " + item.cantidad_pendiente +
                " · Precio pactado: " + dinero.format(item.precio_unitario)),
            campo("Incluir esta línea", incluir), cantidades);
        if (!tieneInventario) grupo.append(elemento("p", inventarios ? "Producto sin inventario configurado. Solo admite rechazo." :
            "Inventario sin verificar. Solo se puede registrar rechazo."));
        alternar();
        zona.append(grupo);
        return { item, incluir, recibida, aceptada, tieneInventario };
    });
    if (!entradas.length) {
        aviso("La orden no tiene unidades pendientes.");
        return;
    }
    const revision = elemento("section", undefined, "compras-formularios");
    revision.hidden = true;
    const resumen = elemento("div");
    const editar = boton("Volver a editar", () => {
        borrador = null;
        zona.hidden = false;
        revision.hidden = true;
        guardar.textContent = "Revisar recepción";
        fecha.focus();
    });
    revision.append(elemento("h3", "Revisión de recepción"), resumen, editar);
    const editor = elemento("div");
    editor.append(zona, revision);
    let borrador = null;
    abrirFormulario("Registrar recepción de la orden #" + orden.id_compra, editor, "Revisar recepción", async () => {
        if (borrador) {
            if (!globalThis.crypto?.randomUUID) throw new ErrorFormulario("El navegador no permite generar una clave segura. No se envió la recepción.");
            const clave = crypto.randomUUID();
            const intento = { orden: orden.id_compra, empleado, clave,
                cuerpo: JSON.stringify({ ...borrador, clave_idempotencia: clave }) };
            try { await preparar(intento); }
            catch {
                throw new ErrorFormulario("No se pudo guardar el intento. Si ya hay una recepción pendiente, vuelve a la orden y actualiza para recuperarla.");
            }
            await enviarRecepcion(intento);
            return;
        }
        const lineas = entradas.filter(entrada => entrada.incluir.checked).map(entrada => {
            const recibida = cantidad(entrada.recibida.value);
            const aceptada = cantidad(entrada.aceptada.value, 0);
            if (recibida > entrada.item.cantidad_pendiente || aceptada > recibida) {
                throw new ErrorFormulario("Las recibidas deben caber en el pendiente y las aceptadas en las recibidas.");
            }
            if (aceptada && !entrada.tieneInventario) throw new ErrorFormulario("Se necesita inventario configurado para aceptar unidades.");
            return { id_detalle_compra: entrada.item.id_detalle_compra, cantidad_recibida: recibida,
                cantidad_aceptada: aceptada, cantidad_rechazada: recibida - aceptada };
        });
        if (!lineas.length || lineas.length > 1000) throw new ErrorFormulario("Selecciona entre 1 y 1000 líneas.");
        const texto = observacion.value.trim();
        if (Array.from(texto).length > 255 || /[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/.test(texto)) {
            throw new ErrorFormulario("La observación debe tener hasta 255 caracteres válidos.");
        }
        const fechaRecepcion = fechaValida(fecha.value);
        fecha.max = hoyEnBogota();
        if (fechaRecepcion > fecha.max) {
            throw new ErrorFormulario("La fecha de recepción no puede ser futura en Colombia.");
        }
        borrador = { id_compra: orden.id_compra, fecha: fechaRecepcion, observacion: texto || null, detalles: lineas };
        const filas = lineas.map(item => {
            const producto = detalles.find(det => det.id_detalle_compra === item.id_detalle_compra);
            return [producto.codigo_producto + " · " + producto.nombre_producto,
                item.cantidad_recibida, item.cantidad_aceptada, item.cantidad_rechazada];
        });
        resumen.replaceChildren(elemento("p", "Fecha: " + borrador.fecha),
            tabla(["Producto", "Recibida", "Aceptada", "Rechazada"], filas, "Resumen de recepción"),
            elemento("p", texto || "Sin observación"));
        zona.hidden = true;
        revision.hidden = false;
        guardar.textContent = "Confirmar recepción";
        editar.focus();
    });
}

async function enviarRecepcion(intento, recuperar = false) {
    let envios;
    let respuesta;
    try {
        if (intento.empleado !== empleado) throw new ErrorApi(403);
        if (recuperar) {
            const { datos } = await api("compras", { consulta: { id: intento.orden } });
            if (datos.compra?.id_compra !== intento.orden) throw new ErrorApi(0, "No se pudo verificar la orden.");
        }
        const csrf = await sesion();
        envios = await marcarEnvio(intento);
        if (!envios) throw new ErrorFormulario("El intento cambió. Actualiza el detalle de la orden.");
        const { datos: expediente } = await api("expedientes_recepcion", { metodo: "POST", cuerpo: intento.cuerpo, csrf });
        if (expediente.estado === "cerrada_sin_ejecucion") {
            throw new ErrorApi(409, "La intención fue cerrada sin ejecución.", false, "recepcion_cerrada_sin_ejecucion");
        }
        respuesta = await api("recepciones", { metodo: "POST", csrf, cuerpo: intento.cuerpo });
        const datos = respuesta.datos;
        if (!Number.isInteger(datos.id_recepcion) || datos.id_recepcion < 1 || datos.id_compra !== intento.orden ||
            !estados.has(datos.estado) || !((respuesta.estado === 201 && datos.reutilizada === false) ||
                (respuesta.estado === 200 && datos.reutilizada === true))) {
            throw new ErrorApi(0, "No se pudo verificar la respuesta de la recepción.", true);
        }
    } catch (error) {
        if (error?.codigo === "recepcion_cerrada_sin_ejecucion") {
            let resuelto = false;
            try { resuelto = await resolverIntento(intento); } catch { /* Mantener la intención local. */ }
            dialogo.close();
            await abrirDetalle(intento.orden);
            aviso("La intención fue cerrada sin ejecución." +
                (resuelto ? "" : " El intento local todavía aparece como pendiente."));
            return;
        }
        let retirado = false;
        if (!recuperar && envios === 1 && !error.incierto && [400, 403, 404, 409, 413, 415].includes(error.estado)) {
            try { retirado = await resolverIntento(intento, true); } catch { /* El intento permanece recuperable. */ }
        }
        dialogo.close();
        await abrirDetalle(intento.orden);
        aviso(mensaje(error) + (retirado ? " Revisa los datos antes de crear otro intento." :
            " El intento original se conserva para recuperación."));
        if (error?.estado === 401) window.location.replace("login.html");
        return;
    }

    let limpiezaFallida = false;
    try { await resolverIntento(intento); } catch { limpiezaFallida = true; }
    dialogo.close();
    const actualizado = await abrirDetalle(intento.orden);
    aviso("Recepción #" + respuesta.datos.id_recepcion +
        (respuesta.estado === 201 ? " registrada." : " recuperada sin duplicar el registro.") +
        (actualizado ? "" : " No se pudo actualizar el detalle. Vuelve a consultarlo.") +
        (limpiezaFallida ? " El intento local sigue visible. Puedes recuperarlo con la misma clave." : ""));
}

function volver() {
    const id = ordenActual;
    ordenActual = null;
    ++versionDetalle;
    ++versionHistorial;
    contenido.replaceChildren();
    detalle.hidden = true;
    listado.hidden = false;
    actualizarNueva();
    cargarLista().then(() => {
        if (ordenActual !== null) return;
        const destino = origenDetalle?.isConnected ? origenDetalle : filas.querySelector('[data-orden="' + id + '"]');
        (destino || $("compras-actualizar")).focus();
    });
}

$("compras-refrescar-detalle").addEventListener("click", () => {
    if (ordenActual && !ocupado) abrirDetalle(ordenActual);
});

for (const control of [filtro, tamano]) control.disabled = false;
for (const control of [proveedor, filtro, tamano]) control.addEventListener("change", () => cargarLista(1));
$("compras-anterior").addEventListener("click", () => cargarLista(pagina - 1));
$("compras-siguiente").addEventListener("click", () => cargarLista(pagina + 1));
$("compras-restablecer").addEventListener("click", () => {
    proveedor.value = filtro.value = "";
    tamano.value = "25";
    cargarLista(1);
});
$("compras-actualizar").addEventListener("click", () => {
    cargarProveedores();
    cargarLista();
});
$("compras-volver").addEventListener("click", volver);
nueva?.addEventListener("click", creador);

const salir = $("boton-cerrar-sesion");
const cuenta = $("mensaje-cuenta");
salir.addEventListener("click", async () => {
    if (ocupado || salir.disabled || !window.confirm("¿Desea cerrar la sesión?")) return;
    salir.disabled = true;
    cuenta.hidden = true;
    try {
        await api("logout", { metodo: "POST", csrf: await sesion() });
        window.location.replace("login.html");
    } catch (error) {
        informar(error, cuenta);
        cuenta.hidden = error.estado === 401;
    } finally {
        salir.disabled = false;
    }
});

const actualizarIntentosOrden = administrador ? montarRecuperacion({
    actor: empleado, tipos: ["orden"], zona: $("compras-intentos"),
    alCambiar: pendiente => {
        altaPendiente = pendiente;
        actualizarNueva();
    },
    peticion: async (ruta, cuerpo) => {
        const respuesta = await api(ruta, { metodo: "POST", csrf: await sesion(), cuerpo: JSON.stringify(cuerpo) });
        return { datos: respuesta.datos, codigo: respuesta.estado };
    },
    alConfirmar: async (_, datos) => {
        await abrirDetalle(datos.id_compra);
        aviso("Se recuperó la orden #" + datos.id_compra + ". Consulta su estado antes de continuar.");
    }
}) : async () => {};

cargarProveedores();
cargarLista(1);

import { marcarIntencion, montarRecuperacion, reservarIntencion, resultadoValido } from "./intentos-operaciones.js?v=polish-001-k";
import { hoyEnBogota } from "./fecha-inventario.js?v=polish-001-k";

//Actualizar tabla automaticamente

//creacion de un objeto  que va a almacenar los diferentes arreglos
//  y cambiar cada vez quese consulte a MariaDB
let datos = {productos: []};
let listadoInventarioCargado = false;
//creacion de una nueva variable para editar productos
let idProductoEditar = null;

// AUTH-004: permisos visuales del empleado.

const esAdministradorInventario =
    document.body.dataset.rol === "Administrador";

async function cargarProductos() {

    const respuesta = await fetchProtegido("./public/api/inventarios.php");

    if(!respuesta.ok){
        throw new Error(`No se pudo cargar el Inventario (HTTP ${respuesta.status})`);
    }

    const resultado = await respuesta.json();
    if (!Array.isArray(resultado?.productos)) {
        throw new Error("Respuesta de inventario inválida");
    }
    datos = resultado;
    listadoInventarioCargado = true;
    actualizarIndicadores();

        llenarMarcas();


    filtrarProductos();
    
}

const tituloDialogo = document.querySelector("#titulo-dialogo");
const botonGuardar = document.querySelector("#boton-guardar");

const campoCodigo = document.querySelector("#codigo-producto");
const campoNombre = document.querySelector("#nombre-producto");
const campoMarca = document.querySelector("#marca-producto");
const campoReferencia = document.querySelector("#referencia-producto");
const campoPrecio = document.querySelector("#precio-producto");
const campoEstado = document.querySelector("#estado-producto");

const buscador = document.querySelector("#buscador-inventario");
const filtroMarca = document.querySelector("#filtro-marca");
const filtroEstado = document.querySelector("#filtro-estado");
const totalProductos = document.querySelector("#total-productos");

const totalEnStock = document.querySelector("#total-en-stock");
const totalPocoStock = document.querySelector("#total-poco-stock");
const totalAgotados = document.querySelector("#total-agotados");
const resumenInventarios = document.querySelector("#resumen-inventarios");
const dialogoInventario = document.querySelector("#dialogo-inventario");
const formularioInventario = document.querySelector("#formulario-inventario");
const tituloInventario = document.querySelector("#titulo-inventario");
const campoInventarioProducto = document.querySelector("#inventario-producto");
const campoStockMinimo = document.querySelector("#inventario-stock-minimo");
const campoUbicacion = document.querySelector("#inventario-ubicacion");
const botonGuardarInventario = document.querySelector("#guardar-inventario");

let productoInventarioSeleccionado = null;

// INV-005G: Elementos del formulario de entradas.

const dialogoEntrada = document.querySelector("#dialogo-entrada");
const formularioEntrada = document.querySelector("#formulario-entrada");
const campoEntradaProducto = document.querySelector("#entrada-producto");
const campoEntradaStock = document.querySelector("#entrada-stock-actual");
const campoEntradaUbicacion = document.querySelector("#entrada-ubicacion");
const campoEntradaCantidad = document.querySelector("#entrada-cantidad");
const campoEntradaCosto = document.querySelector("#entrada-costo");
const campoEntradaFecha = document.querySelector("#entrada-fecha");
const campoEntradaMotivo = document.querySelector("#entrada-motivo");
const valorTotalEntrada = document.querySelector("#entrada-valor-total");
const stockProyectadoEntrada = document.querySelector("#entrada-stock-proyectado");
const botonGuardarEntrada = document.querySelector("#guardar-entrada");
const botonCancelarEntrada = document.querySelector("#cancelar-entrada");

let productoEntradaSeleccionado = null;
let registrandoEntrada = false;

// INV-006C: Elementos del formulario de salidas.

const dialogoSalida = document.querySelector("#dialogo-salida");
const formularioSalida = document.querySelector("#formulario-salida");
const campoSalidaProducto = document.querySelector("#salida-producto");
const campoSalidaStock = document.querySelector("#salida-stock-actual");
const campoSalidaUbicacion = document.querySelector("#salida-ubicacion");
const campoSalidaCantidad = document.querySelector("#salida-cantidad");
const campoSalidaMotivo = document.querySelector("#salida-motivo");
const unidadesSalida = document.querySelector("#salida-unidades");
const stockProyectadoSalida = document.querySelector("#salida-stock-proyectado");
const botonGuardarSalida = document.querySelector("#guardar-salida");
const botonCancelarSalida = document.querySelector("#cancelar-salida");
let productoSalidaSeleccionado = null;
let registrandoSalida = false;



const tabla = document.querySelector("#tabla-productos");
const contadorProductos = document.querySelector("#contador-Productos");

/* constantes que guardan y modifican los objetos relacionados con el cuadro de ingreso de repuestos */
const botonAgregar = document.querySelector(".btn-agregar");
const dialogoProducto = document.querySelector("#dialogo-producto");
const formularioProducto =document.querySelector("#formulario-producto");

botonAgregar.addEventListener("click", function (){

    idProductoEditar = null;
    formularioProducto.reset();


    //Aca avisamos el cambio de titulo cuando agregamos un producto
    tituloDialogo.textContent = "Agregar Producto";
    botonGuardar.textContent = "Guardar";

    dialogoProducto.showModal();
});

/*Capturamos el formulari */
formularioProducto.addEventListener(
    "submit",
    async function (evento) {

        if (
            evento.submitter?.getAttribute("formmethod")
            === "dialog"
        ) {
            return;
        }

        evento.preventDefault();

        const datosFormulario = new FormData(
            formularioProducto
        );

        const editando = idProductoEditar !== null;

        let opciones;

        if (editando) {

            // Convertir FormData en un objeto.
            const datosProducto = Object.fromEntries(
                datosFormulario
            );

            // Agregar el ID del producto seleccionado.
            datosProducto.id = idProductoEditar;

            opciones = {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(datosProducto)
            };

        } else {

            opciones = {
                method: "POST",
                body: datosFormulario
            };
        }

        botonGuardar.disabled = true;

        try {

            const respuesta = await fetchProtegido(
                "./public/api/productos.php",
                opciones
            );

            const resultado = await respuesta.json();

            if (!respuesta.ok) {

               mostrarNotificacion(resultado.mensaje, "error");

                return;
            }
                formularioProducto.reset();

                idProductoEditar = null;

                dialogoProducto.close();

                mostrarNotificacion(
                resultado.mensaje,
                "exito"
            );

            try {

                await cargarProductos();

            } catch (error) {

                console.error(error);

                 mostrarNotificacion(
                     "Los cambios se guardaron, pero no se pudo actualizar la tabla. Recarga la pagina.",
                     "advertencia"
                 );
            }

        } catch (error) {

            console.error(error);

           mostrarNotificacion(
                 "No se pudo confirmar la operacion. Consulta la tabla antes de volver a intentarlo.",
                "error"
            );

        } finally {

            botonGuardar.disabled = false;
        }
    }
);

function clasificarExistencias(producto) {

    if (producto.id_inventario === null) {
        return "sin-configurar";
    }

    if (
        producto.stock_actual === null ||
        producto.stock_minimo === null
    ) {
        return "inconsistente";
    }

    const stock = Number(producto.stock_actual);

    const minimo = Number(producto.stock_minimo);

    if (
        !Number.isInteger(stock) ||
        !Number.isInteger(minimo) ||
        stock < 0 ||
        minimo < 0
    ) {
        return "inconsistente";
    }

    if (stock === 0) {
        return "agotado";
    }

    if (stock <= minimo) {
        return "poco-stock";
    }

    return "en-stock";
}

function actualizarIndicadores() {

    const cantidades = {
        "en-stock": 0,
        "poco-stock": 0,
        "agotado": 0,
        "sin-configurar": 0,
        "inconsistente": 0
    };

    for (const producto of datos.productos) {

        const clasificacion =
            clasificarExistencias(producto);

        cantidades[clasificacion]++;
    }

    totalProductos.textContent =
        datos.productos.length;

    totalEnStock.textContent =
        cantidades["en-stock"];

    totalPocoStock.textContent =
        cantidades["poco-stock"];

    totalAgotados.textContent =
        cantidades["agotado"];

    resumenInventarios.textContent =
        `Productos sin configurar: ${cantidades["sin-configurar"]}`;

    if (cantidades["inconsistente"] > 0) {

        resumenInventarios.textContent +=
            ` | Inventarios por revisar: ${cantidades["inconsistente"]}`;
    }
}

function llenarMarcas() {

    // Conservar la seleccion actual.
    const marcaSeleccionada = filtroMarca.value;

    // Obtener las marcas de los productos.
    const marcas = datos.productos
        .map(producto => (producto.marca ?? "").trim())
        .filter(marca => marca !== "");

    // Eliminar marcas repetidas y ordenar.
    const marcasUnicas = [...new Set(marcas)]
        .sort((a, b) => a.localeCompare(b, "es"));

    // Limpiar las opciones anteriores.
    filtroMarca.replaceChildren();

    // Agregar la opcion general.
    filtroMarca.add(
        new Option("Todas las marcas", "")
    );

    // Crear una opcion por cada marca.
    for (const marca of marcasUnicas) {

        filtroMarca.add(
            new Option(marca, marca)
        );
    }

    // Restaurar la seleccion anterior.
    filtroMarca.value = marcasUnicas.includes(
        marcaSeleccionada
    ) ? marcaSeleccionada : "";
}


//funcion que imprime lo que busca el usuario
//Funcion que filtra para proceder con busquedas

function filtrarProductos() {
    if (!listadoInventarioCargado) return;

    const texto = buscador.value
        .trim()
        .toLowerCase();

    const marcaSeleccionada = filtroMarca.value;

    const estadoSeleccionado = filtroEstado.value;

    const productosFiltrados = datos.productos.filter(
        function (producto) {

            // Comprobar coincidencia de busqueda.
            const coincideTexto =
                producto.nombre.toLowerCase().includes(texto) ||
                producto.codigo.toLowerCase().includes(texto) ||
                (producto.referencia ?? "")
                    .toLowerCase()
                    .includes(texto);

            // Comprobar coincidencia de marca.
            const coincideMarca =
                marcaSeleccionada === "" ||
                (producto.marca ?? "").trim()
                    === marcaSeleccionada;

            // Comprobar coincidencia de estado.
            const coincideEstado =
                estadoSeleccionado === "" ||
                producto.estado.trim().toLowerCase()
                    === estadoSeleccionado;

            // Todas las condiciones deben cumplirse.
            return coincideTexto &&
                coincideMarca &&
                coincideEstado;
        }
    );

    renderizarProductos(productosFiltrados);
}

buscador.addEventListener("input", function(){
    filtrarProductos();
});

filtroMarca.addEventListener(
    "change",
    filtrarProductos
);

filtroEstado.addEventListener(
    "change",
    filtrarProductos
);

//funcion que permite formatear la moneda, creando un objeto qu permite formatear numeros
const formatoPrecio = new Intl.NumberFormat("es-CO", {
    style: "currency",
    currency: "COP",
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
});

dialogoProducto.addEventListener("close", function () {

    document.querySelector(
        "#notificaciones-dialogo"
    ).replaceChildren();

});

function mostrarNotificacion(mensaje, tipo = "exito") {

    const configuraciones = {

        exito: {
            titulo: "Operacion exitosa",
            icono: "fa-circle-check"
        },

        error: {
            titulo: "Error en la operacion",
            icono: "fa-circle-exclamation"
        },

        advertencia: {
            titulo: "Advertencia",
            icono: "fa-triangle-exclamation"
        }
    };

    const configuracion =
        configuraciones[tipo] ??
        configuraciones.error;

    // Seleccionar el contenedor correspondiente.
    const contenedor = document.querySelector(
    dialogoSalida.open
    ? "#notificaciones-salida"
    : dialogoEntrada.open
        ? "#notificaciones-entrada"
        : dialogoInventario.open
            ? "#notificaciones-inventario"
            : dialogoProducto.open
                ? "#notificaciones-dialogo"
                : "#notificaciones"
    );

    const notificacion =
        document.createElement("div");

    notificacion.className =
        `notificacion ${tipo}`;

    const icono = document.createElement("i");

    icono.className =
        `fa-solid ${configuracion.icono} notificacion-icono`;

    icono.setAttribute("aria-hidden", "true");

    const contenido =
        document.createElement("div");

    contenido.className =
        "notificacion-contenido";

    const titulo =
        document.createElement("strong");

    titulo.textContent = configuracion.titulo;

    const texto =
        document.createElement("p");

    texto.textContent = mensaje;

    const botonCerrar =
        document.createElement("button");

    botonCerrar.type = "button";

    botonCerrar.className =
        "notificacion-cerrar";

    botonCerrar.textContent = "×";

    botonCerrar.setAttribute(
        "aria-label",
        "Cerrar notificacion"
    );

    botonCerrar.addEventListener(
        "click",
        function () {
            notificacion.remove();
        }
    );

    contenido.append(titulo, texto);

    notificacion.append(
        icono,
        contenido,
        botonCerrar
    );

    contenedor.appendChild(notificacion);

    // Retirar automaticamente la notificacion.
    setTimeout(function () {
        notificacion.remove();
    }, 5000);
}

async function cambiarEstadoProducto(producto,boton) {

    const activo =
        producto.estado.toLowerCase() === "activo";

    const accion = activo
        ? "desactivar"
        : "reactivar";

    const confirmado = confirm(
        `¿Deseas ${accion} el producto ${producto.nombre}?`
    );

    if (!confirmado) {
        return;
    }

    boton.disabled = true;

    try {

        const id =
            encodeURIComponent(producto.id);

        const respuesta = await fetchProtegido(
            `./public/api/productos.php?id=${id}`,
            {
                method: activo
                    ? "DELETE"
                    : "PATCH"
            }
        );

        const resultado =
            await respuesta.json();

        if (!respuesta.ok) {

            mostrarNotificacion(
                resultado.mensaje,
                "error"
            );

            return;
        }

        mostrarNotificacion(
            resultado.mensaje,
            "exito"
        );

        try {

            await cargarProductos();

        } catch (error) {

            console.error(error);

            mostrarNotificacion(
                "El estado cambio, pero no se pudo actualizar la tabla. Recarga la pagina.",
                "advertencia"
            );
        }

    } catch (error) {

        console.error(error);

        mostrarNotificacion(
            "No se pudo confirmar la operacion. Consulta la tabla.",
            "error"
        );

    } finally {

        boton.disabled = false;
    }
}

function abrirConfiguracionInventario(producto) {

    productoInventarioSeleccionado = producto;

    formularioInventario.reset();

    const configurado =
        producto.id_inventario !== null;

    tituloInventario.textContent = configurado
        ? "Editar configuración"
        : "Configurar inventario";

    campoInventarioProducto.value =
        `${producto.codigo} - ${producto.nombre}`;

    campoStockMinimo.value =
        producto.stock_minimo ?? "";

    campoUbicacion.value =
        producto.ubicacion ?? "";

    botonGuardarInventario.textContent = configurado
        ? "Actualizar configuración"
        : "Guardar configuración";

    dialogoInventario.showModal();
}

formularioInventario.addEventListener(
    "submit",
    async function (evento) {

        if (
            evento.submitter?.getAttribute("formmethod")
            === "dialog"
        ) {
            return;
        }

        evento.preventDefault();

        if (productoInventarioSeleccionado === null) {
            return;
        }

        const editando =
            productoInventarioSeleccionado.id_inventario
            !== null;

        const entrada = {
            id_producto:
                productoInventarioSeleccionado.id_producto,

            stock_minimo:
                campoStockMinimo.value,

            ubicacion:
                campoUbicacion.value
        };

        botonGuardarInventario.disabled = true;

        try {

            const respuesta = await fetchProtegido(
                "./public/api/inventarios.php",
                {
                    method: editando ? "PUT" : "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify(entrada)
                }
            );

            const resultado = await respuesta.json();

            if (!respuesta.ok) {

                mostrarNotificacion(
                    resultado.mensaje,
                    "error"
                );

                return;
            }

            dialogoInventario.close();

            mostrarNotificacion(
                resultado.mensaje,
                "exito"
            );

            try {

                await cargarProductos();

            } catch (error) {

                console.error(error);

                mostrarNotificacion(
                    "La configuración se guardó. Recarga la tabla.",
                    "advertencia"
                );
            }

        } catch (error) {

            console.error(error);

            mostrarNotificacion(
                "No se pudo confirmar la configuración.",
                "error"
            );

        } finally {

            botonGuardarInventario.disabled = false;
        }
    }
);

dialogoInventario.addEventListener(
    "close",
    function () {

        productoInventarioSeleccionado = null;

        document.querySelector(
            "#notificaciones-inventario"
        ).replaceChildren();
    }
);
//funcion que permite organizar la tabla en el front
//El parametro producto =datos.producto puede hacer que se reciba un array
//como argumento, ademas si no hay nada usa datos.productos como argumento

// INV-005G: Formulario de entradas.

function abrirFormularioEntrada(producto) {

    if (
        producto.id_inventario == null ||
        producto.estado.trim().toLowerCase() !== "activo"
    ) {

        mostrarNotificacion(
            "El producto no admite entradas de mercancía.",
            "error"
        );

        return;
    }

    productoEntradaSeleccionado = producto;

    formularioEntrada.reset();

    campoEntradaProducto.value =
        `${producto.codigo} - ${producto.nombre}`;

    campoEntradaStock.value =
        producto.stock_actual ?? "";

    campoEntradaUbicacion.value =
        producto.ubicacion || "Sin asignar";

    campoEntradaFecha.max = hoyEnBogota();
    campoEntradaFecha.value = campoEntradaFecha.max;

    actualizarResumenEntrada();

    dialogoEntrada.showModal();
}

function actualizarResumenEntrada() {

    if (productoEntradaSeleccionado === null) {
        return;
    }

    const cantidad =
        Number(campoEntradaCantidad.value);

    const costo =
        Number(campoEntradaCosto.value);

    const stockActual =
        Number(productoEntradaSeleccionado.stock_actual);

    const cantidadValida =
        Number.isInteger(cantidad) &&
        cantidad > 0 &&
        cantidad <= 2147483647;

    const costoValido =
        /^\d{1,8}(\.\d{1,2})?$/.test(
            campoEntradaCosto.value
        ) &&
        costo > 0;

    valorTotalEntrada.textContent =
        cantidadValida && costoValido
            ? formatoPrecio.format(cantidad * costo)
            : formatoPrecio.format(0);

    stockProyectadoEntrada.textContent =
        Number.isFinite(stockActual)
            ? stockActual + (cantidadValida ? cantidad : 0)
            : "No disponible";
}

campoEntradaCantidad.addEventListener(
    "input",
    actualizarResumenEntrada
);

campoEntradaCosto.addEventListener(
    "input",
    actualizarResumenEntrada
);

botonCancelarEntrada.addEventListener(
    "click",
    function () {

        if (!registrandoEntrada) {
            dialogoEntrada.close();
        }
    }
);

dialogoEntrada.addEventListener(
    "cancel",
    function (evento) {

        if (registrandoEntrada) {
            evento.preventDefault();
        }
    }
);

dialogoEntrada.addEventListener(
    "close",
    function () {

        productoEntradaSeleccionado = null;

        formularioEntrada.reset();

        document.querySelector(
            "#notificaciones-entrada"
        ).replaceChildren();
    }
);

const actorIntentoInventario = Number(document.body.dataset.empleado);

async function obtenerTokenCsrf() {

    const respuesta = await fetchProtegido(
        "./public/api/sesion.php",
        {
            method: "GET",
            credentials: "same-origin",
            cache: "no-store"
        }
    );

    const resultado = await respuesta.json();

    if (!respuesta.ok) {

        throw new Error(
            resultado.mensaje ||
            "No se pudo verificar la sesion"
        );
    }

    if (
        Number(resultado.usuario?.id) !== actorIntentoInventario ||
        typeof resultado.csrf_token !== "string" ||
        resultado.csrf_token === ""
    ) {

        throw new Error(
            "No se recibio un token de seguridad valido"
        );
    }

    return resultado.csrf_token;
}


// Bloquear el envio hasta integrar la API.

// Registrar una entrada mediante la API.

formularioEntrada.addEventListener(
    "submit",
    async function (evento) {

        evento.preventDefault();

        if (
            registrandoEntrada ||
            productoEntradaSeleccionado === null
        ) {
            return;
        }

        if (!formularioEntrada.reportValidity()) {
            return;
        }

        const cantidad =
            Number(campoEntradaCantidad.value);

        const costo =
            campoEntradaCosto.value.trim();

        const motivo =
            campoEntradaMotivo.value.trim();

        // Validaciones adicionales del cliente.

        if (
            !Number.isInteger(cantidad) ||
            cantidad <= 0 ||
            cantidad > 2147483647
        ) {

            mostrarNotificacion(
                "La cantidad debe ser un entero positivo.",
                "error"
            );

            return;
        }

        if (
            !/^\d{1,8}(\.\d{1,2})?$/.test(costo) ||
            Number(costo) <= 0
        ) {

            mostrarNotificacion(
                "El costo unitario no es valido.",
                "error"
            );

            return;
        }

        if (motivo === "" || motivo.length > 255) {

            mostrarNotificacion(
                "Debes ingresar un motivo valido.",
                "error"
            );

            return;
        }

        campoEntradaFecha.max = hoyEnBogota();
        if (!campoEntradaFecha.value || campoEntradaFecha.value > campoEntradaFecha.max) {
            mostrarNotificacion("Ingrese una fecha de recepción que no sea futura en Colombia.", "error");
            campoEntradaFecha.focus();
            return;
        }

        const entrada = {

            id_inventario:
                productoEntradaSeleccionado.id_inventario,

            cantidad: cantidad,

            costo_unitario: costo,

            fecha_recepcion:
                campoEntradaFecha.value,

            motivo: motivo
        };

        // Evitar envios simultaneos.

        registrandoEntrada = true;

        botonGuardarEntrada.disabled = true;
        botonCancelarEntrada.disabled = true;

        botonGuardarEntrada.textContent =
            "Registrando...";

        let solicitudEnviada = false;
        let intento;
        let envios = 0;

        try {

            // Recuperar el token de seguridad.

            const token = await obtenerTokenCsrf();

            // Enviar los datos a la API.

            intento = await reservarIntencion(actorIntentoInventario, "entrada", entrada);
            envios = await marcarIntencion(intento);
            if (!envios) throw new Error("El intento ya no está disponible.");
            solicitudEnviada = true;

            const respuesta = await fetchProtegido(
                "./public/api/entradas.php",
                {
                    method: "POST",

                    credentials: "same-origin",

                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-Token": token
                    },

                    body: JSON.stringify(intento.cuerpo)
                }
            );

            const resultado = await respuesta.json();

            if (respuesta.status >= 500) {

                throw new Error(
                    "No se pudo confirmar la operacion"
                );
            }

            if (!respuesta.ok) {
                if (envios === 1 && [400, 403, 404, 409, 413, 415].includes(respuesta.status)) {
                    await marcarIntencion(intento, true, true).catch(() => {});
                }
                await actualizarIntentosInventario();

                mostrarNotificacion(
                    resultado.mensaje ||
                    "No se pudo registrar la entrada.",
                    "error"
                );

                return;
            }

            if (![200, 201].includes(respuesta.status) || !resultadoValido("entrada", resultado)) {

                throw new Error(
                    "Respuesta inesperada del servidor"
                );
            }

            await marcarIntencion(intento, true).catch(() => {});
            await actualizarIntentosInventario();
            dialogoEntrada.close();

            mostrarNotificacion(
                resultado.mensaje ||
                "Entrada registrada correctamente.",
                "exito"
            );

            // Consultar nuevamente MariaDB.

            try {

                await cargarProductos();

            } catch (error) {

                console.error(error);

                mostrarNotificacion(
                    "La entrada se guardo. Recarga la pagina para actualizar las existencias.",
                    "advertencia"
                );
            }

        } catch (error) {

            console.error(error);

            await actualizarIntentosInventario();
            if (solicitudEnviada) {

                dialogoEntrada.close();

                mostrarNotificacion(
                    "No se pudo confirmar la entrada. Consulta el intento conservado antes de realizar otra operación.",
                    "advertencia"
                );

            } else {

                mostrarNotificacion(
                    error.message,
                    "error"
                );
            }

        } finally {

            registrandoEntrada = false;

            botonGuardarEntrada.disabled = false;
            botonCancelarEntrada.disabled = false;

            botonGuardarEntrada.textContent =
                "Registrar entrada";
        }
    }
);

// ========================================
// INV-006C: FORMULARIO DE SALIDAS
// ========================================

function abrirFormularioSalida(producto) {

    const stock = Number(producto.stock_actual);

    if (
        registrandoSalida ||
        String(producto.estado).toLowerCase() !== "activo" ||
        !producto.id_inventario ||
        !Number.isInteger(stock) ||
        stock <= 0
    ) {

        mostrarNotificacion(
            "El producto no dispone de existencias para retirar.",
            "error"
        );

        return;
    }

    productoSalidaSeleccionado = producto;

    formularioSalida.reset();

    campoSalidaProducto.value =
        `${producto.codigo} - ${producto.nombre}`;

    campoSalidaStock.value = stock;

    campoSalidaUbicacion.value =
        producto.ubicacion || "Sin asignar";

    campoSalidaCantidad.max =
        Math.min(stock, 2147483647);

    actualizarResumenSalida();

    dialogoSalida.showModal();
}


function actualizarResumenSalida() {

    if (productoSalidaSeleccionado === null) {
        return;
    }

    const stock =
        Number(productoSalidaSeleccionado.stock_actual);

    const cantidad =
        Number(campoSalidaCantidad.value);

    const cantidadValida =
        Number.isInteger(cantidad) &&
        cantidad > 0 &&
        cantidad <= stock &&
        cantidad <= 2147483647;

    unidadesSalida.textContent =
        cantidadValida ? cantidad : 0;

    stockProyectadoSalida.textContent =
        cantidadValida ? stock - cantidad : stock;

    if (cantidad > stock) {

        campoSalidaCantidad.setCustomValidity(
            "La cantidad supera el stock disponible"
        );

    } else {

        campoSalidaCantidad.setCustomValidity("");
    }

    botonGuardarSalida.disabled =
        registrandoSalida || !cantidadValida;
}


campoSalidaCantidad.addEventListener(
    "input",
    actualizarResumenSalida
);


botonCancelarSalida.addEventListener(
    "click",
    function () {

        if (!registrandoSalida) {

            dialogoSalida.close();
        }
    }
);


dialogoSalida.addEventListener(
    "cancel",
    function (evento) {

        if (registrandoSalida) {

            evento.preventDefault();
        }
    }
);


dialogoSalida.addEventListener(
    "close",
    function () {

        productoSalidaSeleccionado = null;

        formularioSalida.reset();

        campoSalidaCantidad.setCustomValidity("");

        document.querySelector(
            "#notificaciones-salida"
        ).replaceChildren();
    }
);


// Registrar la salida mediante la API.

formularioSalida.addEventListener(
    "submit",
    async function (evento) {

        evento.preventDefault();

        if (
            registrandoSalida ||
            productoSalidaSeleccionado === null
        ) {
            return;
        }

        if (!formularioSalida.reportValidity()) {
            return;
        }

        const cantidad =
            Number(campoSalidaCantidad.value);

        const stock =
            Number(productoSalidaSeleccionado.stock_actual);

        const motivo =
            campoSalidaMotivo.value.trim();

        // Validaciones del cliente.

        if (
            !Number.isInteger(cantidad) ||
            cantidad <= 0 ||
            cantidad > 2147483647
        ) {

            mostrarNotificacion(
                "La cantidad debe ser un entero positivo.",
                "error"
            );

            return;
        }

        if (cantidad > stock) {

            mostrarNotificacion(
                "La cantidad supera el stock disponible.",
                "error"
            );

            return;
        }

        if (motivo === "" || motivo.length > 255) {

            mostrarNotificacion(
                "Debes ingresar un motivo valido.",
                "error"
            );

            return;
        }

        const salida = {

            id_inventario:
                productoSalidaSeleccionado.id_inventario,

            cantidad: cantidad,

            motivo: motivo
        };

        // Bloquear el formulario durante el envio.

        registrandoSalida = true;

        botonGuardarSalida.disabled = true;

        botonCancelarSalida.disabled = true;

        botonGuardarSalida.textContent =
            "Registrando...";

        let solicitudEnviada = false;
        let intento;
        let envios = 0;

        try {

            // Reutilizar la funcion de entradas.

            const token = await obtenerTokenCsrf();

            intento = await reservarIntencion(actorIntentoInventario, "salida", salida);
            envios = await marcarIntencion(intento);
            if (!envios) throw new Error("El intento ya no está disponible.");
            solicitudEnviada = true;

            const respuesta = await fetchProtegido(
                "./public/api/salidas.php",
                {

                    method: "POST",

                    credentials: "same-origin",

                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-Token": token
                    },

                    body: JSON.stringify(intento.cuerpo)
                }
            );

            const resultado = await respuesta.json();

            if (respuesta.status >= 500) {

                throw new Error(
                    "No se pudo confirmar la operacion"
                );
            }

            if (!respuesta.ok) {
                if (envios === 1 && [400, 403, 404, 409, 413, 415].includes(respuesta.status)) {
                    await marcarIntencion(intento, true, true).catch(() => {});
                }
                await actualizarIntentosInventario();

                // Actualizar los datos si hubo conflicto.

                if (respuesta.status === 409) {

                    dialogoSalida.close();

                    mostrarNotificacion(
                        resultado.mensaje ||
                        "Las existencias han cambiado.",
                        "error"
                    );

                    try {

                        await cargarProductos();

                    } catch (error) {

                        console.error(error);

                        mostrarNotificacion(
                            "Recarga la pagina para consultar el stock actual.",
                            "advertencia"
                        );
                    }

                } else {

                    mostrarNotificacion(
                        resultado.mensaje ||
                        "No se pudo registrar la salida.",
                        "error"
                    );
                }

                return;
            }

            if (![200, 201].includes(respuesta.status) || !resultadoValido("salida", resultado)) {

                throw new Error(
                    "Respuesta inesperada del servidor"
                );
            }

            await marcarIntencion(intento, true).catch(() => {});
            await actualizarIntentosInventario();
            dialogoSalida.close();

            mostrarNotificacion(
                resultado.mensaje ||
                "Salida registrada correctamente.",
                "exito"
            );

            // Actualizar existencias e indicadores.

            try {

                await cargarProductos();

            } catch (error) {

                console.error(error);

                mostrarNotificacion(
                    "La salida se guardo. Recarga la pagina para actualizar las existencias.",
                    "advertencia"
                );
            }

        } catch (error) {

            console.error(error);

            await actualizarIntentosInventario();
            if (solicitudEnviada) {

                dialogoSalida.close();

                mostrarNotificacion(
                    "No se pudo confirmar la salida. Consulta el intento conservado antes de realizar otra operación.",
                    "advertencia"
                );

            } else {

                mostrarNotificacion(
                    error.message,
                    "error"
                );
            }

        } finally {

            registrandoSalida = false;

            botonGuardarSalida.disabled = false;

            botonCancelarSalida.disabled = false;

            botonGuardarSalida.textContent =
                "Registrar salida";

            actualizarResumenSalida();
        }
    }
);

// ========================================
// INV-006C.2: MENU COMPACTO DE ACCIONES
// ========================================

function organizarAccionesProducto(
    celda,
    botonEditar,
    botonEstado,
    botonInventario,
    botonEntrada,
    botonSalida,
    botonHistorial,
    botonLotes
) {
    // Contenedor de acciones rapidas.

    const acciones = document.createElement("div");

    acciones.className = "acciones-rapidas";

    // Boton de opciones adicionales.

    const botonMenu = document.createElement("button");

    botonMenu.type = "button";

    botonMenu.className = "btn-menu-acciones";

    botonMenu.innerHTML =
        '<i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>';

    botonMenu.title = "Mas acciones";

    botonMenu.setAttribute(
        "aria-label",
        "Mas acciones del producto"
    );

    botonMenu.setAttribute("aria-expanded", "false");

    // Crear el menu emergente.

    const menu = document.createElement("div");

    menu.className = "menu-acciones-producto";

    menu.setAttribute("popover", "auto");

    menu.setAttribute(
        "aria-label",
        "Acciones adicionales del producto"
    );

    // Funcion para preparar las opciones.

    function prepararOpcion(boton, icono, texto) {

        boton.classList.add("opcion-menu-accion");

        boton.replaceChildren();

        const elementoIcono =
            document.createElement("i");

        elementoIcono.className =
            "fa-solid " + icono;

        elementoIcono.setAttribute(
            "aria-hidden",
            "true"
        );

        const etiqueta =
            document.createElement("span");

        etiqueta.textContent = texto;

        boton.append(
            elementoIcono,
            etiqueta
        );

        return boton;
    }

    const textoEstado = botonEstado.textContent.trim();

    prepararOpcion(
        botonEditar,
        "fa-pen-to-square",
        "Editar producto"
    );

    prepararOpcion(
        botonInventario,
        "fa-warehouse",
        "Configurar inventario"
    );

    prepararOpcion(
        botonEstado,
        textoEstado === "Desactivar"
            ? "fa-ban"
            : "fa-circle-check",
        textoEstado + " producto"
    );

    const separador =
        document.createElement("div");

    separador.className = "separador-menu-acciones";

    prepararOpcion(
    botonHistorial,
    "fa-clock-rotate-left",
    "Historial de movimientos"
);

prepararOpcion(
    botonLotes,
    "fa-boxes-stacked",
    "Lotes y valoración"
);

// AUTH-004: mostrar acciones segun el rol.

if (esAdministradorInventario) {

    menu.append(
        botonEditar,
        botonInventario,
        botonHistorial,
        botonLotes,
        separador,
        botonEstado
    );

} else {

    menu.append(
        botonHistorial,
        botonLotes
    );

}

    // Abrir y posicionar el menu.

    botonMenu.addEventListener("click", function () {

        if (menu.matches(":popover-open")) {

            menu.hidePopover();

            return;
        }

        menu.showPopover();

        const posicion =
            botonMenu.getBoundingClientRect();

        const ancho = menu.offsetWidth;

        const alto = menu.offsetHeight;

        const izquierda = Math.max(
            8,
            Math.min(
                posicion.right - ancho,
                window.innerWidth - ancho - 8
            )
        );

        let arriba = posicion.bottom + 6;

        if (
            arriba + alto >
            window.innerHeight - 8
        ) {

            arriba = posicion.top - alto - 6;
        }

        arriba = Math.max(8, arriba);

        menu.style.left = izquierda + "px";

        menu.style.top = arriba + "px";
    });

    // Mantener el estado de accesibilidad.

    menu.addEventListener("toggle", function () {

        botonMenu.setAttribute(
            "aria-expanded",
            String(menu.matches(":popover-open"))
        );
    });

    // Cerrar el menu antes de ejecutar una accion.

    menu.addEventListener(
        "click",
        function (evento) {

            if (
                evento.target.closest("button") &&
                menu.matches(":popover-open")
            ) {

                menu.hidePopover();
            }
        },
        true
    );

    // Reutilizar los botones existentes.

    acciones.append(
        botonEntrada,
        botonSalida,
        botonMenu,
        menu
    );

    celda.replaceChildren(acciones);

    celda.classList.add("celda-acciones-compactas");
}


function renderizarProductos(productos = datos.productos) {
    //Contador de productos
    contadorProductos.textContent =
        `Mostrando ${productos.length} de ${datos.productos.length} productos`;
    tabla.textContent ="";

//Mostrar mensaje cuando no hay un resultado
if(productos.length === 0){
    const fila = tabla.insertRow();
    const celda = fila.insertCell();
    celda.colSpan = 11;
    celda.textContent = "No se encontraron productos";
    return;
}
     for(const producto of productos){
    const fila = tabla.insertRow();
    fila.insertCell().textContent =producto.codigo;
    fila.insertCell().textContent =producto.nombre;
    fila.insertCell().textContent =producto.marca;
    fila.insertCell().textContent =producto.referencia;
    fila.insertCell().textContent =formatoPrecio.format(producto.precio);
    const celdaEstado = fila.insertCell();

const estadoNormalizado =
    producto.estado.trim().toLowerCase();

const etiquetaEstado = document.createElement("span");

if (estadoNormalizado === "activo") {

    etiquetaEstado.textContent = "Activo";
    etiquetaEstado.className = "estado-activo";

} else if (estadoNormalizado === "inactivo") {

    etiquetaEstado.textContent = "Inactivo";
    etiquetaEstado.className = "estado-inactivo";

} else {

    etiquetaEstado.textContent = "Desconocido";
    etiquetaEstado.className = "estado-desconocido";
}

celdaEstado.appendChild(etiquetaEstado);

fila.insertCell().textContent = producto.stock_actual ?? "—";

fila.insertCell().textContent = producto.stock_minimo ?? "—";

fila.insertCell().textContent = producto.ubicacion || "Sin asignar";

const celdaExistencias = fila.insertCell();

const clasificacion = clasificarExistencias(producto);

const etiquetas = {
    "en-stock": "En stock",
    "poco-stock": "Poco stock",
    "agotado": "Agotado",
    "sin-configurar": "Sin configurar",
    "inconsistente": "Revisar inventario"
};

const etiquetaExistencias = document.createElement("span");

etiquetaExistencias.textContent = etiquetas[clasificacion];

etiquetaExistencias.className = `etiqueta-existencias ${clasificacion}`;

celdaExistencias.appendChild(etiquetaExistencias);
        
    const celdaAcciones = fila.insertCell();
//creacion del boton editar y su funcion
     const botonEditar = document.createElement("button");

     botonEditar.textContent = "Editar";
     botonEditar.type = "button";
     botonEditar.className = "btn-editar-producto";

     botonEditar.addEventListener("click", function(){

        idProductoEditar = producto.id;
        
        

        campoCodigo.value = producto.codigo;
        campoNombre.value = producto.nombre;
        campoMarca.value = producto.marca;
        campoReferencia.value = producto.referencia;
        campoPrecio.value = producto.precio;
        campoEstado.value = 
            producto.estado.toLowerCase() === "activo" ? "Activo"
            : producto.estado;

            //Aca cambiamos el titulo del formulario cuando editamos un objeto
            tituloDialogo.textContent = "Editar Producto";
            botonGuardar.textContent = "Actualizar";

        dialogoProducto.showModal();
     });

     celdaAcciones.appendChild(botonEditar);

          const botonEstado = document.createElement("button");

     botonEstado.type = "button";

     const activo =
         producto.estado.toLowerCase() === "activo";

     botonEstado.textContent = activo
         ? "Desactivar"
         : "Reactivar";

     botonEstado.className = activo
         ? "btn-desactivar-producto"
         : "btn-reactivar-producto";

     botonEstado.addEventListener("click", function () {

         cambiarEstadoProducto(
             producto,
             botonEstado
         );

     });

     celdaAcciones.appendChild(botonEstado);

     const botonInventario =
    document.createElement("button");

botonInventario.type = "button";

botonInventario.className =
    "btn-configurar-inventario";

botonInventario.textContent =
    producto.id_inventario === null
        ? "Configurar"
        : "Inventario";

botonInventario.addEventListener(
    "click",
    function () {

        abrirConfiguracionInventario(producto);
    }
);

celdaAcciones.appendChild(botonInventario);

// Boton de registro de entradas.

const botonEntrada =
    document.createElement("button");

botonEntrada.type = "button";

botonEntrada.textContent = "Entrada";

botonEntrada.className =
    "btn-registrar-entrada";

botonEntrada.disabled =
    producto.id_inventario == null ||
    producto.estado.trim().toLowerCase() !== "activo";

if (botonEntrada.disabled) {

    botonEntrada.title =
        "Requiere un producto activo con inventario configurado";
}

botonEntrada.addEventListener(
    "click",
    function () {

        abrirFormularioEntrada(producto);
    }
);

celdaAcciones.appendChild(botonEntrada);

// Boton de registro de salidas.

const botonSalida = document.createElement("button");

botonSalida.type = "button";

botonSalida.textContent = "Salida";

botonSalida.className = "btn-registrar-salida";

botonSalida.disabled =
    String(producto.estado).toLowerCase() !== "activo" ||
    !producto.id_inventario ||
    !Number.isFinite(Number(producto.stock_actual)) ||
    Number(producto.stock_actual) <= 0;

if (botonSalida.disabled) {

    botonSalida.title =
        "El producto no dispone de existencias para retirar";
}

botonSalida.addEventListener(
    "click",
    function () {

        abrirFormularioSalida(producto);
    }
);

celdaAcciones.appendChild(botonSalida);

// Boton de historial de movimientos.

const botonHistorial =
    document.createElement("button");

botonHistorial.type = "button";

botonHistorial.textContent = "Historial";

botonHistorial.disabled =
    producto.id_inventario == null;

if (botonHistorial.disabled) {

    botonHistorial.title =
        "El producto requiere un inventario configurado";
}

botonHistorial.addEventListener(
    "click",
    function () {

        abrirHistorial(producto);
    }
);

// Boton de lotes y valoracion.

const botonLotes =
    document.createElement("button");

botonLotes.type = "button";

botonLotes.textContent = "Lotes y valoración";


// Verificar que el inventario este configurado.

botonLotes.disabled =
    !Number.isInteger(Number(producto.id_inventario)) ||
    Number(producto.id_inventario) <= 0;


// Explicar por que la opcion esta deshabilitada.

if (botonLotes.disabled) {

    botonLotes.title =
        "El producto requiere un inventario configurado";
}


// Consultar los lotes del producto seleccionado.

botonLotes.addEventListener(
    "click",
    function () {

        abrirLotes(producto);
    }
);


// Organizar las acciones del producto.

organizarAccionesProducto(
    celdaAcciones,
    botonEditar,
    botonEstado,
    botonInventario,
    botonEntrada,
    botonSalida,
    botonHistorial,
    botonLotes
);

}

     
}

try {
    await cargarProductos();
} catch {
    contadorProductos.textContent = "No se pudo cargar el inventario. Recarga la página para reintentar.";
}

/* ========================================
   INV-007 - HISTORIAL DE MOVIMIENTOS
   ======================================== */

const dialogoHistorial =
    document.getElementById("dialogo-historial");

const cuerpoHistorial =
    document.getElementById("historial-cuerpo");

const buscarHistorial =
    document.getElementById("historial-buscar");

const filtroTipoHistorial =
    document.getElementById("historial-filtro-tipo");

const mensajeHistorial =
    document.getElementById("historial-mensaje");

const contadorHistorial =
    document.getElementById("historial-contador");

let movimientosHistorial = [];

let solicitudHistorial = 0;


// Dibujar los movimientos en la tabla.

function renderizarHistorial() {

    const busqueda =
        buscarHistorial.value.trim().toLowerCase();

    const tipoSeleccionado =
        filtroTipoHistorial.value;

    const visibles = movimientosHistorial.filter(
        function (movimiento) {

            const coincideTipo =
                tipoSeleccionado === "TODOS" ||
                movimiento.tipo === tipoSeleccionado;

            const texto = [
             movimiento.tipo,
             movimiento.motivo,
             movimiento.id_lote,
             movimiento.responsable,
             movimiento.origen,
             movimiento.fecha
             ].join(" ").toLowerCase();

            const coincideBusqueda =
                texto.includes(busqueda);

            return coincideTipo && coincideBusqueda;
        }
    );

    cuerpoHistorial.replaceChildren();

    for (const movimiento of visibles) {

        const fila = cuerpoHistorial.insertRow();

        // Fecha.

        fila.insertCell().textContent =
            movimiento.fecha;

        // Tipo de movimiento.

        const celdaTipo = fila.insertCell();

        const etiquetaTipo =
            document.createElement("span");

        etiquetaTipo.className = "historial-tipo";

        if (movimiento.tipo === "ENTRADA") {

            etiquetaTipo.classList.add(
                "historial-tipo-entrada"
            );

        } else if (movimiento.tipo === "SALIDA") {

            etiquetaTipo.classList.add(
                "historial-tipo-salida"
            );
        }

        etiquetaTipo.textContent = movimiento.tipo;

        celdaTipo.appendChild(etiquetaTipo);

        // Lote.

        fila.insertCell().textContent =
            movimiento.id_lote;

        // Cantidad.

        const signo =
            movimiento.tipo === "ENTRADA"
                ? "+"
                : movimiento.tipo === "SALIDA"
                    ? "-"
                    : "";

        fila.insertCell().textContent =
            signo + movimiento.cantidad;

        // Responsable.

        fila.insertCell().textContent =
            movimiento.responsable;

        // Motivo.

        fila.insertCell().textContent =
            movimiento.motivo;

        // Origen.

        fila.insertCell().textContent =
            movimiento.origen;
    }

    contadorHistorial.textContent =
        `Mostrando ${visibles.length} de ` +
        `${movimientosHistorial.length} movimientos`;

    mensajeHistorial.textContent =
        visibles.length === 0
            ? "No se encontraron movimientos."
            : "Movimientos ordenados del mas reciente al mas antiguo.";
}


// Consultar el historial desde la API.

async function abrirHistorial(producto) {

    const idInventario =
        Number(producto.id_inventario);

    if (
        !Number.isInteger(idInventario) ||
        idInventario <= 0
    ) {

        return;
    }

    const numeroSolicitud = ++solicitudHistorial;

    // Limpiar informacion anterior.

    movimientosHistorial = [];

    cuerpoHistorial.replaceChildren();

    buscarHistorial.value = "";

    filtroTipoHistorial.value = "TODOS";

    buscarHistorial.disabled = true;

    filtroTipoHistorial.disabled = true;

    document.getElementById(
        "historial-producto"
    ).textContent =
        `${producto.codigo} - ${producto.nombre}`;

    document.getElementById(
        "historial-total-entradas"
    ).textContent = "—";

    document.getElementById(
        "historial-total-salidas"
    ).textContent = "—";

    document.getElementById(
        "historial-stock-actual"
    ).textContent = "—";

    mensajeHistorial.textContent =
        "Consultando historial...";

    contadorHistorial.textContent = "";

    if (!dialogoHistorial.open) {

        dialogoHistorial.showModal();
    }

    try {

        const respuesta = await fetchProtegido(
            "./public/api/historial.php?id_inventario=" +
            encodeURIComponent(idInventario),
            {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store"
            }
        );

        const datos = await respuesta.json();

        if (
            numeroSolicitud !== solicitudHistorial ||
            !dialogoHistorial.open
        ) {

            return;
        }

        if (!respuesta.ok) {

            throw new Error(
                datos.mensaje ||
                "No fue posible consultar el historial"
            );
        }

        movimientosHistorial = datos.movimientos;

        document.getElementById(
            "historial-total-entradas"
        ).textContent = datos.resumen.entradas;

        document.getElementById(
            "historial-total-salidas"
        ).textContent = datos.resumen.salidas;

        document.getElementById(
            "historial-stock-actual"
        ).textContent = datos.resumen.stock_actual;

        buscarHistorial.disabled = false;

        filtroTipoHistorial.disabled = false;

        renderizarHistorial();

    } catch (error) {

        if (
            numeroSolicitud !== solicitudHistorial ||
            !dialogoHistorial.open
        ) {

            return;
        }

        console.error(error);

        mensajeHistorial.textContent =
            "Error al consultar el historial: " +
            error.message;
    }
}


// Eventos de los filtros.

buscarHistorial.addEventListener(
    "input",
    renderizarHistorial
);

filtroTipoHistorial.addEventListener(
    "change",
    renderizarHistorial
);


// Cerrar el dialogo.

document.getElementById(
    "cerrar-historial"
).addEventListener("click", function () {

    dialogoHistorial.close();
});

dialogoHistorial.addEventListener(
    "close",
    function () {

        if (dialogoHistorial.open) {
            return;
        }

        solicitudHistorial++;

        movimientosHistorial = [];

        cuerpoHistorial.replaceChildren();
    }
);
/* ========================================
   INV-008 - LOTES Y VALORACION
======================================== */

const dialogoLotes =
    document.getElementById("dialogo-lotes");

const cuerpoLotes =
    document.getElementById("lotes-cuerpo");

const buscarLotes =
    document.getElementById("lotes-buscar");

const filtroEstadoLotes =
    document.getElementById("lotes-filtro-estado");

const mensajeLotes =
    document.getElementById("lotes-mensaje");

const contadorLotes =
    document.getElementById("lotes-contador");

let lotesConsultados = [];

let solicitudLotes = 0;


// Actualizar los indicadores del resumen.

function actualizarResumenLotes(resumen) {

    document.getElementById(
        "lotes-total"
    ).textContent = resumen.total_lotes;

    document.getElementById(
        "lotes-disponibles"
    ).textContent = resumen.lotes_disponibles;

    document.getElementById(
        "lotes-agotados"
    ).textContent = resumen.lotes_agotados;

    document.getElementById(
        "lotes-unidades-iniciales"
    ).textContent = resumen.unidades_iniciales;

    document.getElementById(
        "lotes-unidades-disponibles"
    ).textContent = resumen.unidades_disponibles;

    document.getElementById(
        "lotes-valor-inicial"
    ).textContent = formatoPrecio.format(
        resumen.valor_inicial
    );

    document.getElementById(
        "lotes-valor-actual"
    ).textContent = formatoPrecio.format(
        resumen.valor_actual
    );
}


// Dibujar los lotes aplicando los filtros.

function renderizarLotes() {

    const busqueda =
        buscarLotes.value.trim().toLowerCase();

    const estadoSeleccionado =
        filtroEstadoLotes.value;

    const visibles = lotesConsultados.filter(
        function (lote) {

            const coincideEstado =
                estadoSeleccionado === "TODOS" ||
                lote.estado === estadoSeleccionado;

            const texto = [
                lote.id_lote,
                lote.fecha_recepcion,
                lote.origen,
                lote.estado
            ].join(" ").toLowerCase();

            const coincideBusqueda =
                texto.includes(busqueda);

            return coincideEstado &&
                coincideBusqueda;
        }
    );

    cuerpoLotes.replaceChildren();

    for (const lote of visibles) {

        const fila = cuerpoLotes.insertRow();

        // Identificador del lote.

        fila.insertCell().textContent =
            lote.id_lote;

        // Fecha de recepcion.

        fila.insertCell().textContent =
            lote.fecha_recepcion;

        // Cantidad inicial.

        fila.insertCell().textContent =
            lote.cantidad_inicial;

        // Stock actual.

        fila.insertCell().textContent =
            lote.stock_actual;

        // Costo unitario.

        fila.insertCell().textContent =
            formatoPrecio.format(
                lote.costo_unitario
            );

        // Valor actual.

        fila.insertCell().textContent =
            formatoPrecio.format(
                lote.valor_actual
            );

        // Estado del lote.

        const celdaEstado = fila.insertCell();

        const etiquetaEstado =
            document.createElement("span");

        etiquetaEstado.className =
            "lotes-estado";

        if (lote.estado === "DISPONIBLE") {

            etiquetaEstado.classList.add(
                "lotes-estado-disponible"
            );

        } else if (lote.estado === "AGOTADO") {

            etiquetaEstado.classList.add(
                "lotes-estado-agotado"
            );
        }

        etiquetaEstado.textContent =
            lote.estado;

        celdaEstado.appendChild(
            etiquetaEstado
        );

        // Origen del lote.

        fila.insertCell().textContent =
            lote.origen;
    }

    contadorLotes.textContent =
        `Mostrando ${visibles.length} de ` +
        `${lotesConsultados.length} lotes`;

    if (lotesConsultados.length === 0) {

        mensajeLotes.textContent =
            "Este inventario no tiene lotes registrados.";

    } else if (visibles.length === 0) {

        mensajeLotes.textContent =
            "No se encontraron lotes.";

    } else {

        mensajeLotes.textContent =
            "Lotes ordenados mediante FIFO: " +
            "del mas antiguo al mas reciente.";
    }
}


// Consultar los lotes desde la API.

async function abrirLotes(producto) {

    const idInventario =
        Number(producto.id_inventario);

    if (
        !Number.isInteger(idInventario) ||
        idInventario <= 0
    ) {
        return;
    }

    const numeroSolicitud = ++solicitudLotes;

    // Limpiar la informacion anterior.

    lotesConsultados = [];

    cuerpoLotes.replaceChildren();

    buscarLotes.value = "";

    filtroEstadoLotes.value = "TODOS";

    buscarLotes.disabled = true;

    filtroEstadoLotes.disabled = true;

    document.getElementById(
        "lotes-producto"
    ).textContent =
        `${producto.codigo} - ${producto.nombre}`;

    // Mostrar indicadores pendientes de carga.

    const indicadores = [
        "lotes-total",
        "lotes-disponibles",
        "lotes-agotados",
        "lotes-valor-inicial",
        "lotes-valor-actual",
        "lotes-unidades-iniciales",
        "lotes-unidades-disponibles"
    ];

    for (const indicador of indicadores) {

        document.getElementById(
            indicador
        ).textContent = "\u2014";
    }

    mensajeLotes.textContent =
        "Consultando lotes y valoracion...";

    contadorLotes.textContent = "";

    if (!dialogoLotes.open) {

        dialogoLotes.showModal();
    }

    dialogoLotes.scrollTop = 0;

    try {

        const respuesta = await fetchProtegido(
            "./public/api/lotes.php?id_inventario=" +
            encodeURIComponent(idInventario),
            {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store"
            }
        );

        const datos = await respuesta.json();

        // Ignorar respuestas antiguas.

        if (
            numeroSolicitud !== solicitudLotes ||
            !dialogoLotes.open
        ) {
            return;
        }

        if (!respuesta.ok) {

            throw new Error(
                datos.mensaje ||
                "No fue posible consultar los lotes"
            );
        }

        // Validar la estructura de la respuesta.

        if (
            !datos.resumen ||
            !Array.isArray(datos.lotes)
        ) {

            throw new Error(
                "Respuesta de lotes invalida"
            );
        }

        lotesConsultados = datos.lotes;

        actualizarResumenLotes(
            datos.resumen
        );

        buscarLotes.disabled = false;

        filtroEstadoLotes.disabled = false;

        renderizarLotes();

    } catch (error) {

        if (
            numeroSolicitud !== solicitudLotes ||
            !dialogoLotes.open
        ) {
            return;
        }

        console.error(error);

        mensajeLotes.textContent =
            "Error al consultar los lotes: " +
            error.message;
    }
}


// Eventos de los filtros.

buscarLotes.addEventListener(
    "input",
    renderizarLotes
);

filtroEstadoLotes.addEventListener(
    "change",
    renderizarLotes
);


// Cerrar el dialogo.

document.getElementById(
    "cerrar-lotes"
).addEventListener("click", function () {

    dialogoLotes.close();
});


dialogoLotes.addEventListener(
    "close",
    function () {

        if (dialogoLotes.open) {
            return;
        }

        solicitudLotes++;

        lotesConsultados = [];

        cuerpoLotes.replaceChildren();
    }
);

/* ========================================
   CIERRE AUTOMATICO DEL MENU DE ACCIONES
======================================== */

// Cerrar los menus de acciones abiertos.

function cerrarMenusAcciones() {

    const menusAbiertos = document.querySelectorAll(
        ".menu-acciones-producto:popover-open"
    );

    for (const menu of menusAbiertos) {

        menu.hidePopover();
    }
}


// Cerrar al desplazar la pagina o la tabla.

window.addEventListener(
    "scroll",
    cerrarMenusAcciones,
    {
        capture: true,
        passive: true
    }
);


// Cerrar al cambiar el tamano de la ventana.

window.addEventListener(
    "resize",
    cerrarMenusAcciones
);


/* ========================================
   AUTH-002 - CIERRE DE SESION
======================================== */

const botonCerrarSesion = document.getElementById(
    "boton-cerrar-sesion"
);

const mensajeCuenta = document.getElementById(
    "mensaje-cuenta"
);

botonCerrarSesion.addEventListener(
    "click",
    async function () {

        botonCerrarSesion.disabled = true;
        mensajeCuenta.hidden = true;

        try {

            const respuestaSesion = await fetchProtegido(
                "./public/api/sesion.php",
                {
                    method: "GET",
                    credentials: "same-origin",
                    cache: "no-store"
                }
            );

            if (respuestaSesion.status === 401) {

                window.location.replace("login.html");

                return;
            }

            const sesion = await respuestaSesion.json();

            if (
                !respuestaSesion.ok ||
                typeof sesion.csrf_token !== "string" ||
                sesion.csrf_token === ""
            ) {
                throw new Error(
                    "No fue posible verificar la sesion"
                );
            }

            const respuesta = await fetchProtegido(
                "./public/api/logout.php",
                {
                    method: "POST",

                    credentials: "same-origin",

                    headers: {
                        "X-CSRF-Token": sesion.csrf_token
                    }
                }
            );

            if (respuesta.status === 401) {

                window.location.replace("login.html");

                return;
            }

            const resultado = await respuesta.json();

            if (!respuesta.ok) {

                throw new Error(
                    resultado.mensaje ||
                    "No fue posible cerrar la sesion"
                );
            }

            window.location.replace("login.html");

        } catch (error) {

            mensajeCuenta.textContent = error.message;

            mensajeCuenta.hidden = false;

        } finally {

            botonCerrarSesion.disabled = false;
        }
    }
);

window.addEventListener("pageshow", function (evento) {

    if (evento.persisted) {

        window.location.reload();
    }
});



/* ========================================
   AUTH-002 - CIERRE DE SESION
======================================== */



// Verificar nuevamente el acceso si el navegador
// restaura una pagina desde su historial.

window.addEventListener("pageshow", function (evento) {

    if (evento.persisted) {

        window.location.reload();
    }
});

/* ========================================
   AUTH-002 - PETICIONES HTTP PROTEGIDAS
======================================== */

async function fetchProtegido(url, opciones = {}) {

    const metodo = (
        opciones.method || "GET"
    ).toUpperCase();

    const headers = new Headers(
        opciones.headers || {}
    );

    // Agregar CSRF en operaciones que modifican datos.

    if (
        !["GET", "HEAD", "OPTIONS"].includes(metodo) &&
        !headers.has("X-CSRF-Token")
    ) {

        const token = await obtenerTokenCsrf();

        headers.set("X-CSRF-Token", token);
    }

    const respuesta = await fetch(
        url,
        {
            ...opciones,
            headers: headers,
            credentials: "same-origin",
            cache: "no-store"
        }
    );

    // Redirigir cuando la sesion ya no sea valida.

    if (respuesta.status === 401) {

        window.location.replace("login.html");
    }

    return respuesta;
}

const actualizarIntentosInventario = montarRecuperacion({
    actor: actorIntentoInventario, tipos: ["entrada", "salida"], zona: document.querySelector("#intentos-inventario"),
    peticion: async (ruta, datos) => {
        const csrf = await obtenerTokenCsrf();
        const respuesta = await fetchProtegido("./public/api/" + ruta + ".php", { method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf }, body: JSON.stringify(datos) });
        if (!respuesta.ok) throw new Error("No se pudo comprobar el resultado.");
        return { codigo: respuesta.status, datos: await respuesta.json() };
    },
    alConfirmar: async (_, datos) => {
        mostrarNotificacion(datos.mensaje || "Operación confirmada.", "exito");
        await cargarProductos().catch(() => {});
    }
});

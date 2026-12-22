const mensajes = {
    400: "Revisa los datos ingresados.",
    401: "Tu sesión venció. Inicia sesión para continuar.",
    403: "La sesión o los permisos no permiten esta operación.",
    404: "El registro solicitado no está disponible.",
    409: "Los datos cambiaron o la operación no cumple una condición del servidor.",
    413: "La solicitud es demasiado grande.",
    415: "El servidor rechazó el formato de la solicitud.",
    429: "Hay demasiadas solicitudes. Espera antes de volver a intentarlo.",
    500: "El servidor no pudo completar la solicitud."
};

const conflictos = new Map([
    ["Producto no disponible", "El producto ya no está disponible."],
    ["Proveedor no disponible", "El proveedor ya no está disponible."],
    ["Asociacion comercial no disponible", "La asociación comercial ya no está activa."],
    ["Producto repetido en la orden", "El producto ya está en la orden."],
    ["No se puede cancelar una orden con recepciones", "La orden ya tiene recepciones y no se puede cancelar."],
    ["No se puede confirmar una orden sin detalles", "Agrega al menos una línea antes de confirmar."],
    ["La recepcion supera las unidades pendientes", "La cantidad recibida supera el pendiente actual."],
    ["El producto no tiene inventario configurado", "El producto no tiene inventario configurado."],
    ["Clave de idempotencia reutilizada con otro contenido", "El intento entra en conflicto con un registro existente."]
]);

export class ErrorApi extends Error {
    constructor(estado, mensaje, incierto = false, codigo = null) {
        super(mensaje || mensajes[estado] || "No se pudo completar la solicitud.");
        this.estado = estado;
        this.incierto = incierto;
        this.codigo = codigo;
    }
}

export async function api(ruta, { metodo = "GET", consulta, cuerpo, csrf, signal } = {}) {
    const destino = new URL("public/api/" + ruta + ".php", window.location.href);
    if (consulta) destino.search = new URLSearchParams(consulta);
    const headers = { Accept: "application/json" };
    if (cuerpo !== undefined) headers["Content-Type"] = "application/json";
    if (csrf) headers["X-CSRF-Token"] = csrf;

    const abort = new AbortController();
    const cancelar = () => abort.abort();
    signal?.addEventListener("abort", cancelar, { once: true });
    if (signal?.aborted) cancelar();
    const limite = setTimeout(cancelar, 20000);
    try {
        const respuesta = await fetch(destino, {
            method: metodo, headers, body: cuerpo, credentials: "same-origin",
            cache: "no-store", redirect: "error", signal: abort.signal
        });
        const esJson = respuesta.headers.get("Content-Type")?.toLowerCase().startsWith("application/json");
        const datos = esJson ? await respuesta.json().catch(() => null) : null;
        if (!respuesta.ok) {
            throw new ErrorApi(respuesta.status, conflictos.get(datos?.mensaje),
                typeof datos?.mensaje !== "string" || respuesta.status >= 500, datos?.codigo);
        }
        if (!datos || typeof datos !== "object") {
            throw new ErrorApi(0, "El servidor devolvió una respuesta ilegible.", true);
        }
        return { datos, estado: respuesta.status };
    } catch (error) {
        if (error instanceof ErrorApi || signal?.aborted) throw error;
        throw new ErrorApi(0, "No se pudo comprobar la respuesta del servidor.", true);
    } finally {
        clearTimeout(limite);
        signal?.removeEventListener("abort", cancelar);
    }
}

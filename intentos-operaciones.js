
const nombreTabla = "pendientes";
let base;

function abrir() {
    if (!base) {
        base = new Promise((resolve, reject) => {
            const solicitud = indexedDB.open("utorepuestos-intenciones:" + location.pathname.slice(0, location.pathname.lastIndexOf("/") + 1), 1);
            solicitud.onupgradeneeded = () => solicitud.result.createObjectStore(nombreTabla, {keyPath: "slot"});
            solicitud.onsuccess = () => {
                const db = solicitud.result;
                db.onversionchange = () => { db.close(); base = null; };
                resolve(db);
            };
            solicitud.onerror = solicitud.onblocked = () => reject(new Error("No se pudo abrir el registro de intentos."));
        }).catch(error => { base = null; throw error; });
    }
    return base;
}

async function operar(modo, accion) {
    const db = await abrir();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(nombreTabla, modo, {durability: "strict"});
        let valor;
        tx.oncomplete = () => resolve(valor);
        tx.onabort = () => reject(tx.error || new Error("No se pudo conservar el intento."));
        accion(tx.objectStore(nombreTabla), x => { valor = x; });
    });
}

function localizar(slot) {
    return operar("readonly", (tabla, responder) => {
        const consulta = tabla.get(slot);
        consulta.onsuccess = () => responder(consulta.result);
    });
}

export async function reservarIntencion(actor, tipo, datos) {
    if (!Number.isSafeInteger(actor) || actor < 1 || !globalThis.crypto?.randomUUID) {
        throw new Error("No se pudo identificar con seguridad la operación.");
    }
    const slot = actor + ":" + tipo;
    const clave = crypto.randomUUID();
    const intento = { slot, tipo, clave, envios: 0, cuerpo: {...datos, clave_idempotencia: clave} };
    try {
        await operar("readwrite", tabla => tabla.add(intento));
    } catch (error) {
        if (error.name === "ConstraintError") {
            throw new Error("Hay un intento pendiente para esta operación. Consulta su resultado antes de continuar.");
        }
        throw error;
    }
    return intento;
}

export function marcarIntencion(intento, retirar = false, soloPrimero = false) {
    return operar("readwrite", (tabla, responder) => {
        const consulta = tabla.get(intento.slot);
        consulta.onsuccess = () => {
            const actual = consulta.result;
            if (!actual || actual.clave !== intento.clave) return;
            if (retirar) {
                if (soloPrimero && actual.envios !== 1) return;
                tabla.delete(intento.slot);
                responder(true);
                return;
            }
            actual.envios += 1;
            tabla.put(actual);
            responder(actual.envios);
        };
    });
}

export function resultadoValido(tipo, datos) {
    const entero = n => Number.isInteger(n) && n > 0;
    if (tipo === "orden") return entero(datos?.id_compra) && datos.estado === "PENDIENTE";
    if (tipo === "entrada") return entero(datos?.id_entrada) && entero(datos.id_lote);
    return entero(datos?.id_inventario) && Array.isArray(datos.movimientos) && datos.movimientos.length > 0;
}

export function montarRecuperacion({ actor, tipos, zona, peticion, alConfirmar, alCambiar = () => {} }) {
    zona.setAttribute("aria-live", "polite");
    const crearBoton = (texto, accion) => {
        const boton = document.createElement("button");
        boton.type = "button";
        boton.className = "btn-intento";
        boton.textContent = texto;
        boton.addEventListener("click", async () => {
            boton.disabled = true;
            try { await accion(); }
            finally { boton.disabled = false; }
        });
        return boton;
    };

    async function actualizar() {
        try {
            const intenciones = await Promise.all(tipos.map(tipo => localizar(actor + ":" + tipo)));
            const pendientes = intenciones.filter(Boolean);
            zona.replaceChildren(...pendientes.map(fila));
            alCambiar(pendientes.length > 0);
        } catch {
            zona.textContent = "No está disponible el almacenamiento de operaciones pendientes.";
            alCambiar(true);
        }
    }

    function fila(intento) {
        const articulo = document.createElement("div");
        articulo.className = "intento-operacion";
        const estado = document.createElement("p");
        estado.textContent = "Hay un intento pendiente de " + intento.tipo + ".";
        const retirar = async datos => {
            await marcarIntencion(intento, true);
            await actualizar();
            await alConfirmar(intento.tipo, datos);
        };
        const consultar = crearBoton("Consultar resultado", async () => {
            estado.textContent = "Consultando resultado…";
            try {
                const {datos} = await peticion("resultado_intencion", {tipo: intento.tipo, clave: intento.clave});
                if (datos?.estado === "confirmado" && resultadoValido(intento.tipo, datos.resultado)) {
                    await retirar(datos.resultado);
                    return;
                }
                estado.textContent = "El resultado sigue indeterminado. Puedes revisar o confirmar el reenvío con la misma clave.";
                reenviar.hidden = false;
            } catch {
                estado.textContent = "No se pudo comprobar el resultado. El intento se conserva.";
            }
        });
        const reenviar = crearBoton("Reenviar el intento original", async () => {
            if (!window.confirm("¿Reenviar exactamente la misma operación? Se conservará la clave original.")) return;
            reenviar.disabled = true;
            estado.textContent = "Enviando el intento original…";
            try {
                const envios = await marcarIntencion(intento);
                if (!envios) { await actualizar(); return; }
                const rutas = {entrada: "entradas", salida: "salidas", orden: "compras"};
                const {datos, codigo} = await peticion(rutas[intento.tipo], intento.cuerpo);
                if (![200, 201].includes(codigo) || !resultadoValido(intento.tipo, datos)) {
                    throw new Error("Resultado inválido");
                }
                await retirar(datos);
            } catch {
                estado.textContent = "La confirmación está pendiente. Se conserva el intento original.";
            }
        });
        reenviar.hidden = true;
        articulo.append(estado, consultar, reenviar);
        return articulo;
    }

    window.addEventListener("pageshow", actualizar);
    actualizar();
    return actualizar;
}

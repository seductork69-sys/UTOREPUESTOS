const almacen = "recepciones";
const aplicacion = location.pathname.slice(0, location.pathname.lastIndexOf("/") + 1).toLowerCase();
let conexion;

function abrir() {
    if (!conexion) {
        conexion = new Promise((resolver, rechazar) => {
            const solicitud = indexedDB.open("utorepuestos-compras:" + aplicacion, 1);
            solicitud.onupgradeneeded = () => solicitud.result.createObjectStore(almacen, { keyPath: "orden" });
            solicitud.onerror = () => rechazar(solicitud.error);
            solicitud.onblocked = () => rechazar(new Error("Almacenamiento bloqueado"));
            solicitud.onsuccess = () => {
                const db = solicitud.result;
                db.onversionchange = () => {
                    db.close();
                    conexion = undefined;
                };
                resolver(db);
            };
        }).catch(error => {
            conexion = undefined;
            throw error;
        });
    }
    return conexion;
}

async function operar(modo, ejecutar) {
    const db = await abrir();
    return new Promise((resolver, rechazar) => {
        const transaccion = db.transaction(almacen, modo, { durability: "strict" });
        let resultado;
        transaccion.oncomplete = () => resolver(resultado);
        transaccion.onabort = () => rechazar(transaccion.error || new Error("No se pudo guardar el intento"));
        ejecutar(transaccion.objectStore(almacen), valor => { resultado = valor; });
    });
}

export function pendiente(orden) {
    return operar("readonly", (tabla, resolver) => {
        const consulta = tabla.get(orden);
        consulta.onsuccess = () => resolver(consulta.result);
    });
}

export function preparar(intento) {
    return operar("readwrite", tabla => tabla.add({ ...intento, envios: 0 }));
}

export function marcarEnvio(intento) {
    return operar("readwrite", (tabla, resolver) => {
        const consulta = tabla.get(intento.orden);
        consulta.onsuccess = () => {
            const actual = consulta.result;
            if (!actual || actual.clave !== intento.clave || actual.empleado !== intento.empleado) return;
            actual.envios += 1;
            tabla.put(actual);
            resolver(actual.envios);
        };
    });
}

export function resolverIntento(intento, soloPrimerEnvio = false) {
    return operar("readwrite", (tabla, resolver) => {
        const consulta = tabla.get(intento.orden);
        consulta.onsuccess = () => {
            const actual = consulta.result;
            if (!actual || actual.clave !== intento.clave || actual.empleado !== intento.empleado) return;
            if (soloPrimerEnvio && actual.envios !== 1) return;
            tabla.delete(intento.orden);
            resolver(true);
        };
    });
}

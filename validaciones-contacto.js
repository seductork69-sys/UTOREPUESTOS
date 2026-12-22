"use strict";

function normalizarTelefonoColombiano(valor) {
    const telefono = valor.replace(/^ +| +$(?![\s\S])/g, "");
    if (telefono === "") {
        return "";
    }

    const partes = /^(?:\+57 ?)?(3[0-9]{9}|60[1245678][0-9]{7})(?![\s\S])/.exec(telefono);
    return partes === null ? null : partes[1];
}

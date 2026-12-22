"use strict";

const botonSalida = document.getElementById("boton-cerrar-sesion");
const mensajeCuenta = document.getElementById("mensaje-cuenta");

botonSalida.addEventListener("click", async () => {
    if (botonSalida.disabled || !window.confirm("¿Desea cerrar la sesión?")) {
        return;
    }

    botonSalida.disabled = true;
    mensajeCuenta.hidden = true;
    try {
        const sesion = await fetch("public/api/sesion.php", {
            credentials: "same-origin",
            cache: "no-store"
        });
        if (sesion.status === 401) {
            window.location.replace("login.html");
            return;
        }
        if (!sesion.ok) throw new Error();

        const datos = await sesion.json();
        if (datos.autenticado !== true || typeof datos.csrf_token !== "string" || !datos.csrf_token) {
            throw new Error();
        }
        const salida = await fetch("public/api/logout.php", {
            method: "POST",
            credentials: "same-origin",
            cache: "no-store",
            headers: { "X-CSRF-Token": datos.csrf_token }
        });
        if (!salida.ok && salida.status !== 401) throw new Error();
        window.location.replace("login.html");
    } catch {
        mensajeCuenta.textContent = "No se pudo cerrar la sesión. Vuelve a intentarlo.";
        mensajeCuenta.hidden = false;
    } finally {
        botonSalida.disabled = false;
        if (!mensajeCuenta.hidden && document.getElementById("menu-usuario").matches(":popover-open")) {
            botonSalida.focus();
        }
    }
});

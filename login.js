
const formulario = document.getElementById(
    "formulario-login"
);

const campoCorreo = document.getElementById(
    "correo"
);

const campoClave = document.getElementById(
    "clave"
);

const botonLogin = document.getElementById(
    "boton-login"
);

const mensajeLogin = document.getElementById(
    "mensaje-login"
);

function mostrarMensaje(texto, tipo) {

    mensajeLogin.textContent = texto;

    mensajeLogin.className = `mensaje ${tipo}`;

    mensajeLogin.hidden = false;
}

formulario.addEventListener(
    "submit",
    async function (evento) {

        evento.preventDefault();

        mensajeLogin.hidden = true;

        const correo = campoCorreo.value.trim();

        const clave = campoClave.value;

        botonLogin.disabled = true;

        botonLogin.textContent = "Verificando...";

        try {

            const respuesta = await fetch(
                "public/api/login.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    credentials: "same-origin",

                    body: JSON.stringify({
                        correo: correo,
                        clave: clave
                    })
                }
            );

            const resultado = await respuesta.json();

            if (!respuesta.ok) {

                mostrarMensaje(
                    resultado.mensaje ||
                    "No fue posible iniciar sesión",
                    "error"
                );

                campoClave.value = "";

                campoClave.focus();

                return;
            }

            formulario.reset();

            window.location.replace(
                ["Administrador", "Almacenista"].includes(resultado.usuario?.rol)
                    ? "index.php"
                    : "inventario.php"
            );

        } catch (error) {

            mostrarMensaje(
                "No fue posible comunicarse con el servidor.",
                "error"
            );

        } finally {

            botonLogin.disabled = false;

            botonLogin.textContent = "Iniciar sesión";
        }
    }
);

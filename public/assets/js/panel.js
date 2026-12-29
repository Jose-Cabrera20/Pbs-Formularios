/* ========================================
   PANEL DE ADMINISTRACIÓN
   Cambio de estado: comentario obligatorio y confirmación.
   (El servidor vuelve a validar todo; esto solo ayuda al usuario.)
======================================== */

document.addEventListener("DOMContentLoaded", () => {

    const formulario = document.getElementById("formEstado");

    if (!formulario) {
        return;
    }

    const actual = formulario.dataset.actual;
    const estados = JSON.parse(formulario.dataset.estados || "{}");

    const selector = document.getElementById("nuevoEstado");
    const comentario = document.getElementById("comentario");
    const marcaObligatorio = document.getElementById("comentarioObligatorio");

    const modalElemento = document.getElementById("modalEstado");
    const modal = window.bootstrap ? new bootstrap.Modal(modalElemento) : null;

    let confirmado = false;

    // El comentario es obligatorio al cerrar o al reabrir una cerrada
    function comentarioObligatorio() {
        return selector.value === "cerrada" || actual === "cerrada";
    }

    function actualizarObligatorio() {
        const obligatorio = comentarioObligatorio();

        marcaObligatorio.hidden = !obligatorio;
        comentario.required = obligatorio;
    }

    function mostrarError(mensaje) {
        comentario.classList.add("is-invalid");

        let aviso = comentario.parentElement.querySelector(".invalid-feedback");

        if (!aviso) {
            aviso = document.createElement("div");
            aviso.className = "invalid-feedback";
            comentario.insertAdjacentElement("afterend", aviso);
        }

        aviso.textContent = mensaje;
        comentario.focus();
    }

    selector.addEventListener("change", actualizarObligatorio);

    comentario.addEventListener("input", () => {
        comentario.classList.remove("is-invalid");
    });

    formulario.addEventListener("submit", (evento) => {

        if (confirmado) {
            return;
        }

        evento.preventDefault();

        if (comentarioObligatorio() && comentario.value.trim() === "") {
            mostrarError(actual === "cerrada"
                ? "Escribe un comentario explicando por qué se reabre la denuncia."
                : "Escribe un comentario explicando cómo se resolvió la denuncia.");
            return;
        }

        // Sin Bootstrap no hay ventana de confirmación: se envía directamente
        if (!modal) {
            confirmado = true;
            formulario.submit();
            return;
        }

        document.getElementById("modalDesde").textContent = estados[actual] || actual;
        document.getElementById("modalHacia").textContent = estados[selector.value] || selector.value;

        modal.show();
    });

    document.getElementById("confirmarEstado").addEventListener("click", () => {
        confirmado = true;
        document.getElementById("confirmarEstado").disabled = true;
        formulario.submit();
    });

    actualizarObligatorio();
});


/* ========================================
   USUARIOS
   Usuario sugerido, contraseña temporal, copiar datos y confirmaciones.
======================================== */

document.addEventListener("DOMContentLoaded", () => {

    // Confirmación antes de generar otra contraseña o desactivar una cuenta
    document.querySelectorAll("form[data-confirmar]").forEach((formulario) => {
        formulario.addEventListener("submit", (evento) => {
            if (!confirm(formulario.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });

    if (document.getElementById("formUsuario")) {

        const nombre = document.getElementById("nombre");
        const usuario = document.getElementById("usuario");

        // "María López Díaz" → "maria.lopez"
        const sugerir = (texto) => texto
            .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
            .toLowerCase().trim().split(/\s+/).slice(0, 2).join(".")
            .replace(/[^a-z0-9._-]/g, "");

        nombre.addEventListener("input", () => {
            if (usuario.dataset.propio === undefined) {
                usuario.value = sugerir(nombre.value);
            }
        });

        // Si lo escriben a mano (o ya venía escrito), no se vuelve a sugerir
        if (usuario.value !== "") {
            usuario.dataset.propio = "";
        }

        usuario.addEventListener("input", () => {
            usuario.dataset.propio = "";
        });

        const contrasena = document.getElementById("contrasena");
        const otras = JSON.parse(contrasena.dataset.otras);
        let indice = 0;

        document.getElementById("otraContrasena").addEventListener("click", () => {
            indice = (indice + 1) % otras.length;
            contrasena.value = otras[indice];
        });
    }

    const copiar = document.getElementById("copiarAcceso");

    if (copiar) {

        copiar.addEventListener("click", async () => {

            const texto = [...document.querySelectorAll("#datosAcceso > div")]
                .map((fila) => fila.querySelector("dt").textContent + ": " + fila.querySelector("dd").textContent)
                .join("\n");

            let copiado = true;

            try {
                await navigator.clipboard.writeText(texto);
            } catch {
                // Sin HTTPS el navegador no da acceso al portapapeles: método antiguo
                const area = document.createElement("textarea");
                area.value = texto;
                document.body.append(area);
                area.select();
                copiado = document.execCommand("copy");
                area.remove();
            }

            copiar.querySelector("span").textContent = copiado
                ? "Datos copiados"
                : "No se pudo copiar: selecciónalos a mano";
        });
    }
});

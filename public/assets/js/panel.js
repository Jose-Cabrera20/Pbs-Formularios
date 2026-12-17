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


document.addEventListener("DOMContentLoaded", function () {

    // ========================================
    // PANTALLA DE REVISIÓN: evitar doble envío
    // ========================================

    const formEnviar = document.getElementById("formEnviar");

    if (formEnviar) {

        formEnviar.addEventListener("submit", function () {

            document.getElementById("btnEnviar").disabled = true;

        });

        window.addEventListener("pageshow", function () {

            document.getElementById("btnEnviar").disabled = false;

        });

    }


    const formulario = document.getElementById("formDenuncia");

    if (!formulario) {
        return;
    }


    // ========================================
    // MODOS DE IDENTIFICACIÓN
    // ========================================

    const identificaciones = document.querySelectorAll(
        'input[name="identificacion"]'
    );

    const datosPersonales = document.getElementById(
        "datosPersonales"
    );

    function actualizarIdentificacion() {

        const seleccionado = document.querySelector(
            'input[name="identificacion"]:checked'
        );

        document.querySelectorAll(
            ".identification-card"
        ).forEach(function (tarjeta) {

            tarjeta.classList.remove("selected");

        });

        seleccionado.closest(
            ".identification-card"
        ).classList.add("selected");

        const esAnonima = seleccionado.value === "anonima";

        datosPersonales.hidden = esAnonima;
        datosPersonales.disabled = esAnonima;

        if (esAnonima) {

            datosPersonales.querySelectorAll(
                "input"
            ).forEach(function (campo) {

                campo.value = "";

            });

        }

    }

    identificaciones.forEach(function (radio) {

        radio.addEventListener(
            "change",
            actualizarIdentificacion
        );

    });

    actualizarIdentificacion();


    // ========================================
    // CATEGORÍAS Y TIPOS DE DENUNCIA
    // ========================================

    const categoria = document.getElementById("categoria");
    const tipo = document.getElementById("tipo");

    // La lista viene de la base de datos (tablas categorias y tipos_denuncia), vía el atributo data-tipos
    const tiposDenuncia = JSON.parse(tipo.dataset.tipos || "{}");

    function llenarTipos(seleccionado) {

        tipo.replaceChildren(
            new Option("Selecciona un tipo", "")
        );

        const opciones = tiposDenuncia[categoria.value] || [];

        tipo.disabled = opciones.length === 0;

        opciones.forEach(function (nombre) {

            tipo.add(
                new Option(nombre, nombre, false, nombre === seleccionado)
            );

        });

    }

    categoria.addEventListener("change", function () {

        llenarTipos("");

    });

    // Al volver de revisión o tras un error, se restaura el tipo elegido
    llenarTipos(tipo.dataset.seleccionado || "");


    // ========================================
    // CONTADOR DE CARACTERES
    // ========================================

    const descripcion = document.getElementById("descripcion");
    const contador = document.getElementById("contador");

    function actualizarContador() {

        contador.textContent = descripcion.value.length;

    }

    descripcion.addEventListener("input", actualizarContador);

    actualizarContador();


    // ========================================
    // FECHA DEL INCIDENTE
    // ========================================

    const fecha = document.getElementById("fecha");
    const hoy = new Date();

    const anio = hoy.getFullYear();

    const mes = String(
        hoy.getMonth() + 1
    ).padStart(2, "0");

    const dia = String(
        hoy.getDate()
    ).padStart(2, "0");

    fecha.max = `${anio}-${mes}-${dia}`;

    // Calendario propio en formato dd/mm/aaaa, sin importar el idioma
    // del navegador. Se sigue enviando al servidor como aaaa-mm-dd.
    // Si flatpickr no carga, queda el selector nativo del navegador.
    if (window.flatpickr) {

        flatpickr(fecha, {
            locale: "es",
            dateFormat: "Y-m-d",   // Valor que recibe PHP
            altInput: true,
            altFormat: "d/m/Y",    // Lo que ve el usuario
            allowInput: true,      // Permite escribir la fecha
            maxDate: "today",
            disableMobile: true,   // Mismo calendario en celulares
            ariaDateFormat: "j \\de F \\de Y"
        });

        // El campo visible toma el id "fecha" para que la etiqueta
        // y el enlace "Editar" de la revisión lo encuentren
        const fechaVisible = fecha._flatpickr && fecha._flatpickr.altInput;

        if (fechaVisible) {
            fecha.id = "fechaValor";
            fechaVisible.id = "fecha";
            fechaVisible.placeholder = "dd/mm/aaaa";
        }

    }


    // ========================================
    // VALIDACIÓN DE ARCHIVOS
    // ========================================

    const adjuntos = document.getElementById("adjuntos");

    const listaArchivos = document.getElementById(
        "listaArchivos"
    );

    const errorArchivos = document.getElementById(
        "errorArchivos"
    );

    const uploadArea = document.getElementById("uploadArea");

    const extensionesPermitidas = [
        "pdf",
        "jpg",
        "jpeg",
        "png",
        "doc",
        "docx"
    ];

    const tamanoMaximo = 10 * 1024 * 1024;

    // Cantidad máxima total (viene de config/app.php)
    const cantidadMaxima = Number(adjuntos.dataset.maximo) || 5;

    // Peso máximo de todo el envío (post_max_size de PHP; 0 = sin límite).
    // Si se supera, PHP descarta también el texto, así que se avisa antes.
    const totalMaximo = Number(adjuntos.dataset.maximoTotal) || Infinity;
    const reservaTexto = 100 * 1024;

    const adjuntosGuardados = document.getElementById(
        "adjuntosGuardados"
    );

    // Archivos que el servidor ya recibió (al volver de revisión)
    function cantidadGuardados() {

        return adjuntosGuardados.querySelectorAll(
            "[data-guardado]"
        ).length;

    }

    adjuntosGuardados.addEventListener("click", function (evento) {

        const boton = evento.target.closest("[data-eliminar-guardado]");

        if (!boton) {
            return;
        }

        // Al quitarlo del formulario ya no se envía su "conservar_adjuntos[]"
        boton.closest("[data-guardado]").remove();

        errorArchivos.textContent = "";

    });

    // Archivos aceptados hasta el momento. Se mantienen aquí porque
    // el input se vacía cada vez que el usuario abre el selector.
    let archivosSeleccionados = [];

    function validarArchivos(archivosNuevos) {

        const errores = [];

        for (const archivo of archivosNuevos) {

            const extension = archivo.name
                .split(".")
                .pop()
                .toLowerCase();

            if (!extensionesPermitidas.includes(extension)) {

                errores.push(
                    `${archivo.name}: formato no permitido.`
                );

                continue;

            }

            if (archivo.size > tamanoMaximo) {

                errores.push(
                    `${archivo.name}: supera los 10 MB.`
                );

                continue;

            }

            const repetido = archivosSeleccionados.some(
                function (existente) {
                    return existente.name === archivo.name &&
                        existente.size === archivo.size;
                }
            );

            if (repetido) {

                errores.push(
                    `${archivo.name}: ya fue agregado.`
                );

                continue;

            }

            if (archivosSeleccionados.length + cantidadGuardados() >= cantidadMaxima) {

                errores.push(
                    `${archivo.name}: máximo ${cantidadMaxima} archivos.`
                );

                continue;

            }

            const pesoTotal = archivosSeleccionados.reduce(
                function (suma, existente) {
                    return suma + existente.size;
                },
                archivo.size
            );

            if (pesoTotal + reservaTexto > totalMaximo) {

                errores.push(
                    `${archivo.name}: los archivos juntos superan el máximo de ${Math.floor(totalMaximo / 1024 / 1024)} MB por envío.`
                );

                continue;

            }

            archivosSeleccionados.push(archivo);

        }

        errorArchivos.textContent = errores.join(" ");

        sincronizarInput();
        mostrarArchivos();

    }


    // COPIAR LA LISTA AL INPUT PARA QUE SE ENVÍE CON EL FORMULARIO

    function sincronizarInput() {

        const lista = new DataTransfer();

        archivosSeleccionados.forEach(function (archivo) {
            lista.items.add(archivo);
        });

        adjuntos.files = lista.files;

    }


    // MOSTRAR ARCHIVOS SELECCIONADOS

    function mostrarArchivos() {

        listaArchivos.replaceChildren();

        archivosSeleccionados.forEach(
            function (archivo, indice) {

                const item = document.createElement("div");
                item.className = "file-item";

                const esImagen = /\.(jpe?g|png)$/i.test(archivo.name);

                const icono = document.createElement("i");
                icono.setAttribute(
                    "data-lucide",
                    esImagen ? "image" : "file-text"
                );

                const nombre = document.createElement("span");
                nombre.className = "flex-grow-1";

                nombre.textContent = archivo.name;

                const eliminar = document.createElement("button");

                eliminar.type = "button";
                eliminar.className = "btn btn-sm btn-outline-danger";
                eliminar.textContent = "Eliminar";
                eliminar.setAttribute(
                    "aria-label",
                    `Eliminar ${archivo.name}`
                );

                eliminar.addEventListener("click", function () {

                    archivosSeleccionados.splice(indice, 1);

                    errorArchivos.textContent = "";

                    sincronizarInput();
                    mostrarArchivos();

                });

                item.append(icono, nombre, eliminar);
                listaArchivos.appendChild(item);

            }
        );

        if (window.lucide) {

            lucide.createIcons();

        }

    }

    adjuntos.addEventListener("change", function () {

        validarArchivos(Array.from(adjuntos.files));

    });


    // ARRASTRAR Y SOLTAR ARCHIVOS

    uploadArea.addEventListener("dragover", function (evento) {

        evento.preventDefault();

        uploadArea.classList.add("dragover");

    });

    uploadArea.addEventListener("dragleave", function () {

        uploadArea.classList.remove("dragover");

    });

    uploadArea.addEventListener("drop", function (evento) {

        evento.preventDefault();

        uploadArea.classList.remove("dragover");

        validarArchivos(Array.from(evento.dataTransfer.files));

    });


    // ========================================
    // ENVÍO DEL FORMULARIO
    // ========================================

    const btnSiguiente = document.getElementById("btnSiguiente");

    formulario.addEventListener("submit", function (evento) {

        if (!formulario.checkValidity()) {

            evento.preventDefault();

            formulario.reportValidity();

            return;

        }

        // Evita enviar dos veces mientras se suben los archivos
        btnSiguiente.disabled = true;
        btnSiguiente.setAttribute("aria-busy", "true");

    });

    // Si el usuario regresa con el botón "Atrás" del navegador
    window.addEventListener("pageshow", function () {

        btnSiguiente.disabled = false;
        btnSiguiente.removeAttribute("aria-busy");

    });

});

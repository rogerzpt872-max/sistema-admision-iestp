(() => {

    "use strict";

    document.addEventListener(
        "DOMContentLoaded",
        function () {

            const tabla =
                document.getElementById(
                    "tablaResultados"
                );

            const buscador =
                document.getElementById(
                    "buscarResultado"
                );

            const selector =
                document.getElementById(
                    "registrosPorPagina"
                );

            const textoRegistros =
                document.getElementById(
                    "textoRegistros"
                );

            const paginacion =
                document.getElementById(
                    "paginacionResultados"
                );

            if (
                !tabla
                || !buscador
                || !selector
                || !textoRegistros
                || !paginacion
            ) {
                return;
            }


            /*
             * =====================================================
             * FILAS Y ESTADO
             * =====================================================
             */

            const filas =
                Array.from(
                    tabla.querySelectorAll(
                        "tbody tr[data-search]"
                    )
                );

            let paginaActual = 1;

            let registrosPorPagina =
                validarCantidadRegistros(
                    Number(selector.value)
                );

            let temporizadorBusqueda =
                null;

            const claveCantidad =
                "admision_resultados_registros";

            const claveBusqueda =
                "admision_resultados_busqueda";


            /*
             * =====================================================
             * ALMACENAMIENTO LOCAL
             * =====================================================
             */

            function localStorageDisponible() {

                try {

                    const clavePrueba =
                        "__resultados_prueba__";

                    window.localStorage.setItem(
                        clavePrueba,
                        "1"
                    );

                    window.localStorage.removeItem(
                        clavePrueba
                    );

                    return true;

                } catch (error) {

                    console.warn(
                        "LocalStorage no está disponible.",
                        error
                    );

                    return false;

                }

            }

            const permiteLocalStorage =
                localStorageDisponible();


            /*
             * =====================================================
             * UTILIDADES
             * =====================================================
             */

            function validarCantidadRegistros(
                cantidad
            ) {

                const cantidadesPermitidas = [
                    10,
                    25,
                    50,
                    100
                ];

                return cantidadesPermitidas.includes(
                    cantidad
                )
                    ? cantidad
                    : 10;

            }


            function normalizar(texto) {

                return String(
                    texto ?? ""
                )
                    .toLocaleLowerCase(
                        "es-PE"
                    )
                    .normalize("NFD")
                    .replace(
                        /[\u0300-\u036f]/g,
                        ""
                    )
                    .replace(
                        /\s+/g,
                        " "
                    )
                    .trim();

            }


            function obtenerFilasFiltradas() {

                const termino =
                    normalizar(
                        buscador.value
                    );

                if (termino === "") {
                    return filas;
                }

                return filas.filter(
                    function (fila) {

                        const contenido =
                            fila.dataset.search
                            ||
                            fila.textContent
                            ||
                            "";

                        return normalizar(
                            contenido
                        ).includes(
                            termino
                        );

                    }
                );

            }


            /*
             * =====================================================
             * BOTONES DE PAGINACIÓN
             * =====================================================
             */

            function crearBoton(
                texto,
                pagina,
                activo = false,
                deshabilitado = false,
                etiqueta = ""
            ) {

                const boton =
                    document.createElement(
                        "button"
                    );

                boton.type =
                    "button";

                boton.textContent =
                    texto;

                boton.classList.toggle(
                    "active",
                    activo
                );

                boton.disabled =
                    deshabilitado;

                if (etiqueta !== "") {

                    boton.setAttribute(
                        "aria-label",
                        etiqueta
                    );

                }

                if (activo) {

                    boton.setAttribute(
                        "aria-current",
                        "page"
                    );

                }

                boton.addEventListener(
                    "click",
                    function () {

                        if (
                            deshabilitado
                            || pagina === paginaActual
                        ) {
                            return;
                        }

                        paginaActual =
                            pagina;

                        renderizar();

                        tabla.scrollIntoView({
                            behavior:
                                "smooth",
                            block:
                                "start"
                        });

                    }
                );

                return boton;

            }


            function crearSeparador() {

                const separador =
                    document.createElement(
                        "span"
                    );

                separador.textContent =
                    "…";

                separador.className =
                    "pagination-ellipsis";

                separador.setAttribute(
                    "aria-hidden",
                    "true"
                );

                return separador;

            }


            function obtenerPaginasVisibles(
                totalPaginas
            ) {

                if (totalPaginas <= 7) {

                    return Array.from(
                        {
                            length:
                                totalPaginas
                        },
                        function (
                            _,
                            indice
                        ) {

                            return indice + 1;

                        }
                    );

                }

                const paginas = [
                    1
                ];

                const inicio =
                    Math.max(
                        2,
                        paginaActual - 2
                    );

                const fin =
                    Math.min(
                        totalPaginas - 1,
                        paginaActual + 2
                    );

                if (inicio > 2) {
                    paginas.push("...");
                }

                for (
                    let pagina = inicio;
                    pagina <= fin;
                    pagina++
                ) {

                    paginas.push(
                        pagina
                    );

                }

                if (
                    fin
                    <
                    totalPaginas - 1
                ) {

                    paginas.push("...");

                }

                paginas.push(
                    totalPaginas
                );

                return paginas;

            }


            function renderizarPaginacion(
                totalPaginas
            ) {

                paginacion.replaceChildren();

                paginacion.appendChild(
                    crearBoton(
                        "Anterior",
                        Math.max(
                            1,
                            paginaActual - 1
                        ),
                        false,
                        paginaActual === 1,
                        "Ir a la página anterior"
                    )
                );

                obtenerPaginasVisibles(
                    totalPaginas
                ).forEach(
                    function (pagina) {

                        if (
                            pagina
                            ===
                            "..."
                        ) {

                            paginacion.appendChild(
                                crearSeparador()
                            );

                            return;

                        }

                        paginacion.appendChild(
                            crearBoton(
                                String(pagina),
                                pagina,
                                pagina === paginaActual,
                                false,
                                "Ir a la página "
                                + pagina
                            )
                        );

                    }
                );

                paginacion.appendChild(
                    crearBoton(
                        "Siguiente",
                        Math.min(
                            totalPaginas,
                            paginaActual + 1
                        ),
                        false,
                        paginaActual
                            ===
                            totalPaginas,
                        "Ir a la página siguiente"
                    )
                );

            }


            /*
             * =====================================================
             * FILA VACÍA
             * =====================================================
             */

            function obtenerFilaVacia() {

                let filaVacia =
                    tabla.querySelector(
                        "tbody tr.resultados-vacios"
                    );

                if (!filaVacia) {

                    filaVacia =
                        document.createElement(
                            "tr"
                        );

                    filaVacia.className =
                        "resultados-vacios empty-row";

                    const celda =
                        document.createElement(
                            "td"
                        );

                    const totalColumnas =
                        tabla.querySelectorAll(
                            "thead th"
                        ).length;

                    celda.colSpan =
                        Math.max(
                            1,
                            totalColumnas
                        );

                    celda.textContent =
                        "No existen resultados para esta búsqueda.";

                    filaVacia.appendChild(
                        celda
                    );

                    tabla
                        .querySelector("tbody")
                        ?.appendChild(
                            filaVacia
                        );

                }

                return filaVacia;

            }


            /*
             * =====================================================
             * RENDERIZADO
             * =====================================================
             */

            function renderizar() {

                const filtradas =
                    obtenerFilasFiltradas();

                const total =
                    filtradas.length;

                const totalPaginas =
                    Math.max(
                        1,
                        Math.ceil(
                            total
                            /
                            registrosPorPagina
                        )
                    );

                if (
                    paginaActual
                    >
                    totalPaginas
                ) {

                    paginaActual =
                        totalPaginas;

                }

                filas.forEach(
                    function (fila) {

                        fila.hidden =
                            true;

                    }
                );

                const filaVacia =
                    obtenerFilaVacia();

                filaVacia.hidden =
                    total !== 0;

                const inicio =
                    (
                        paginaActual - 1
                    )
                    *
                    registrosPorPagina;

                const fin =
                    Math.min(
                        inicio
                        +
                        registrosPorPagina,
                        total
                    );

                filtradas
                    .slice(
                        inicio,
                        fin
                    )
                    .forEach(
                        function (fila) {

                            fila.hidden =
                                false;

                        }
                    );

                if (total === 0) {

                    textoRegistros.textContent =
                        "No se encontraron registros.";

                } else {

                    textoRegistros.textContent =
                        "Mostrando "
                        +
                        (
                            inicio + 1
                        )
                        +
                        " a "
                        +
                        fin
                        +
                        " de "
                        +
                        total
                        +
                        " registros";

                }

                renderizarPaginacion(
                    totalPaginas
                );

            }


            /*
             * =====================================================
             * RESTAURAR PREFERENCIAS
             * =====================================================
             */

            if (permiteLocalStorage) {

                try {

                    const cantidadGuardada =
                        Number(
                            window.localStorage.getItem(
                                claveCantidad
                            )
                        );

                    registrosPorPagina =
                        validarCantidadRegistros(
                            cantidadGuardada
                        );

                    selector.value =
                        String(
                            registrosPorPagina
                        );

                    const busquedaGuardada =
                        window.localStorage.getItem(
                            claveBusqueda
                        );

                    if (
                        busquedaGuardada
                        !==
                        null
                    ) {

                        buscador.value =
                            busquedaGuardada;

                    }

                } catch (error) {

                    console.warn(
                        "No fue posible recuperar las preferencias.",
                        error
                    );

                }

            }


            /*
             * =====================================================
             * EVENTOS
             * =====================================================
             */

            buscador.addEventListener(
                "input",
                function () {

                    window.clearTimeout(
                        temporizadorBusqueda
                    );

                    temporizadorBusqueda =
                        window.setTimeout(
                            function () {

                                paginaActual =
                                    1;

                                if (
                                    permiteLocalStorage
                                ) {

                                    try {

                                        window.localStorage.setItem(
                                            claveBusqueda,
                                            buscador.value
                                        );

                                    } catch (error) {

                                        console.warn(
                                            "No fue posible guardar la búsqueda.",
                                            error
                                        );

                                    }

                                }

                                renderizar();

                            },
                            250
                        );

                }
            );


            selector.addEventListener(
                "change",
                function () {

                    registrosPorPagina =
                        validarCantidadRegistros(
                            Number(
                                selector.value
                            )
                        );

                    selector.value =
                        String(
                            registrosPorPagina
                        );

                    paginaActual =
                        1;

                    if (
                        permiteLocalStorage
                    ) {

                        try {

                            window.localStorage.setItem(
                                claveCantidad,
                                String(
                                    registrosPorPagina
                                )
                            );

                        } catch (error) {

                            console.warn(
                                "No fue posible guardar la cantidad de registros.",
                                error
                            );

                        }

                    }

                    renderizar();

                }
            );


            /*
             * =====================================================
             * ESTADO INICIAL
             * =====================================================
             */

            renderizar();

        }
    );

})();
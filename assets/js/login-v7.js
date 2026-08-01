(() => {

    "use strict";

    document.addEventListener(
        "DOMContentLoaded",
        function () {

            /*
             * =====================================================
             * FECHA Y HORA
             * =====================================================
             */

            const fecha =
                document.getElementById(
                    "fechaActual"
                );

            const hora =
                document.getElementById(
                    "horaActual"
                );

            let temporizadorReloj = null;

            function actualizarReloj() {

                const ahora = new Date();

                if (fecha) {

                    fecha.textContent =
                        ahora.toLocaleDateString(
                            "es-PE",
                            {
                                weekday: "long",
                                day: "2-digit",
                                month: "long",
                                year: "numeric"
                            }
                        );

                }

                if (hora) {

                    hora.textContent =
                        ahora.toLocaleTimeString(
                            "es-PE",
                            {
                                hour: "2-digit",
                                minute: "2-digit",
                                second: "2-digit",
                                hour12: false
                            }
                        );

                }

            }

            function iniciarReloj() {

                if (temporizadorReloj !== null) {

                    window.clearInterval(
                        temporizadorReloj
                    );

                }

                actualizarReloj();

                temporizadorReloj =
                    window.setInterval(
                        actualizarReloj,
                        1000
                    );

            }

            iniciarReloj();


            /*
             * =====================================================
             * MOSTRAR U OCULTAR CONTRASEÑA
             * =====================================================
             */

            const password =
                document.getElementById(
                    "password"
                );

            const togglePassword =
                document.getElementById(
                    "togglePassword"
                );

            if (
                password
                && togglePassword
            ) {

                togglePassword.setAttribute(
                    "aria-label",
                    "Mostrar contraseña"
                );

                togglePassword.setAttribute(
                    "aria-pressed",
                    "false"
                );

                togglePassword.addEventListener(
                    "click",
                    function () {

                        const mostrar =
                            password.type
                            ===
                            "password";

                        password.type =
                            mostrar
                                ? "text"
                                : "password";

                        togglePassword.textContent =
                            mostrar
                                ? "◌"
                                : "◉";

                        togglePassword.setAttribute(
                            "aria-label",
                            mostrar
                                ? "Ocultar contraseña"
                                : "Mostrar contraseña"
                        );

                        togglePassword.setAttribute(
                            "aria-pressed",
                            mostrar
                                ? "true"
                                : "false"
                        );

                        password.focus();

                    }
                );

            }


            /*
             * =====================================================
             * LOCALSTORAGE
             * =====================================================
             */

            function localStorageDisponible() {

                try {

                    const clavePrueba =
                        "__admision_prueba__";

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

            const usuario =
                document.getElementById(
                    "usuario"
                );

            const recordar =
                document.getElementById(
                    "recordarUsuario"
                );

            const formulario =
                document.getElementById(
                    "formLogin"
                );

            if (
                usuario
                && recordar
                && permiteLocalStorage
            ) {

                try {

                    const guardado =
                        window.localStorage.getItem(
                            "admision_usuario_recordado"
                        );

                    if (
                        guardado
                        && usuario.value.trim()
                        ===
                        ""
                    ) {

                        usuario.value =
                            guardado;

                        recordar.checked =
                            true;

                    }

                } catch (error) {

                    console.warn(
                        "No fue posible recuperar el usuario.",
                        error
                    );

                }

            }


            /*
             * =====================================================
             * ENVÍO DEL FORMULARIO
             * =====================================================
             */

            if (formulario) {

                const botonEnviar =
                    formulario.querySelector(
                        'button[type="submit"]'
                    );

                let formularioEnviado =
                    false;

                formulario.addEventListener(
                    "submit",
                    function (evento) {

                        if (formularioEnviado) {

                            evento.preventDefault();

                            return;

                        }

                        formularioEnviado =
                            true;

                        if (
                            permiteLocalStorage
                            && usuario
                            && recordar
                        ) {

                            try {

                                if (recordar.checked) {

                                    window.localStorage.setItem(
                                        "admision_usuario_recordado",
                                        usuario.value.trim()
                                    );

                                } else {

                                    window.localStorage.removeItem(
                                        "admision_usuario_recordado"
                                    );

                                }

                            } catch (error) {

                                console.warn(
                                    "No fue posible guardar el usuario.",
                                    error
                                );

                            }

                        }

                        if (botonEnviar) {

                            botonEnviar.disabled =
                                true;

                            botonEnviar.setAttribute(
                                "aria-busy",
                                "true"
                            );

                            botonEnviar.dataset.textoOriginal =
                                botonEnviar.textContent
                                || "";

                            botonEnviar.textContent =
                                "Validando acceso...";

                        }

                    }
                );

            }


            /*
             * =====================================================
             * CARRUSEL
             * =====================================================
             */

            const carrusel =
                document.getElementById(
                    "careerCarousel"
                );

            if (!carrusel) {

                return;

            }

            const slides =
                Array.from(
                    carrusel.querySelectorAll(
                        ".career-slide"
                    )
                );

            const indicadores =
                Array.from(
                    carrusel.querySelectorAll(
                        ".carousel-indicators button"
                    )
                );

            const anterior =
                document.getElementById(
                    "careerPrevious"
                );

            const siguiente =
                document.getElementById(
                    "careerNext"
                );


            /*
             * Carrusel vacío
             */

            if (slides.length === 0) {

                anterior?.remove();

                siguiente?.remove();

                indicadores.forEach(
                    function (indicador) {

                        indicador.remove();

                    }
                );

                return;

            }


            /*
             * Solo una diapositiva
             */

            if (slides.length === 1) {

                slides[0].classList.add(
                    "active"
                );

                slides[0].setAttribute(
                    "aria-hidden",
                    "false"
                );

                anterior?.remove();

                siguiente?.remove();

                indicadores.forEach(
                    function (
                        indicador,
                        posicion
                    ) {

                        indicador.style.display =
                            posicion === 0
                                ? "block"
                                : "none";

                        indicador.setAttribute(
                            "aria-current",
                            posicion === 0
                                ? "true"
                                : "false"
                        );

                    }
                );

                return;

            }


            /*
             * Intervalo del carrusel
             */

            const intervaloConfigurado =
                Number(
                    carrusel.dataset.interval
                );

            const intervalo =
                Number.isFinite(
                    intervaloConfigurado
                )
                && intervaloConfigurado >= 2000
                && intervaloConfigurado <= 30000
                    ? intervaloConfigurado
                    : 5000;

            let indiceActual = 0;

            let temporizadorCarrusel = null;

            let pausadoPorInteraccion = false;


            /*
             * Mostrar diapositiva
             */

            function mostrar(indice) {

                if (
                    !Number.isFinite(
                        indice
                    )
                ) {

                    return;

                }

                indiceActual =
                    (
                        indice
                        +
                        slides.length
                    )
                    %
                    slides.length;

                slides.forEach(
                    function (
                        slide,
                        posicion
                    ) {

                        const activo =
                            posicion
                            ===
                            indiceActual;

                        slide.classList.toggle(
                            "active",
                            activo
                        );

                        slide.setAttribute(
                            "aria-hidden",
                            activo
                                ? "false"
                                : "true"
                        );

                        if (activo) {

                            slide.removeAttribute(
                                "inert"
                            );

                        } else {

                            slide.setAttribute(
                                "inert",
                                ""
                            );

                        }

                    }
                );

                indicadores.forEach(
                    function (
                        indicador,
                        posicion
                    ) {

                        const activo =
                            posicion
                            ===
                            indiceActual;

                        indicador.classList.toggle(
                            "active",
                            activo
                        );

                        indicador.setAttribute(
                            "aria-current",
                            activo
                                ? "true"
                                : "false"
                        );

                        indicador.setAttribute(
                            "aria-label",
                            "Mostrar carrera "
                            +
                            (
                                posicion
                                +
                                1
                            )
                        );

                    }
                );

            }


            /*
             * Detener carrusel
             */

            function detener() {

                if (
                    temporizadorCarrusel
                    !==
                    null
                ) {

                    window.clearInterval(
                        temporizadorCarrusel
                    );

                    temporizadorCarrusel =
                        null;

                }

            }


            /*
             * Iniciar carrusel
             */

            function iniciar() {

                detener();

                if (
                    document.hidden
                    || pausadoPorInteraccion
                ) {

                    return;

                }

                temporizadorCarrusel =
                    window.setInterval(
                        function () {

                            mostrar(
                                indiceActual
                                +
                                1
                            );

                        },
                        intervalo
                    );

            }


            /*
             * Reinicio después de navegación manual
             */

            function reiniciar() {

                pausadoPorInteraccion =
                    false;

                iniciar();

            }


            /*
             * Botón anterior
             */

            if (anterior) {

                anterior.setAttribute(
                    "aria-label",
                    "Mostrar carrera anterior"
                );

                anterior.addEventListener(
                    "click",
                    function () {

                        mostrar(
                            indiceActual
                            -
                            1
                        );

                        reiniciar();

                    }
                );

            }


            /*
             * Botón siguiente
             */

            if (siguiente) {

                siguiente.setAttribute(
                    "aria-label",
                    "Mostrar carrera siguiente"
                );

                siguiente.addEventListener(
                    "click",
                    function () {

                        mostrar(
                            indiceActual
                            +
                            1
                        );

                        reiniciar();

                    }
                );

            }


            /*
             * Indicadores
             */

            indicadores.forEach(
                function (
                    indicador,
                    posicion
                ) {

                    indicador.addEventListener(
                        "click",
                        function () {

                            const indiceRecibido =
                                Number(
                                    indicador.dataset.slide
                                );

                            mostrar(
                                Number.isFinite(
                                    indiceRecibido
                                )
                                    ? indiceRecibido
                                    : posicion
                            );

                            reiniciar();

                        }
                    );

                }
            );


            /*
             * Pausa con el mouse
             */

            carrusel.addEventListener(
                "mouseenter",
                function () {

                    pausadoPorInteraccion =
                        true;

                    detener();

                }
            );

            carrusel.addEventListener(
                "mouseleave",
                function () {

                    pausadoPorInteraccion =
                        false;

                    iniciar();

                }
            );


            /*
             * Pausa con teclado
             */

            carrusel.addEventListener(
                "focusin",
                function () {

                    pausadoPorInteraccion =
                        true;

                    detener();

                }
            );

            carrusel.addEventListener(
                "focusout",
                function (evento) {

                    if (
                        evento.relatedTarget
                        &&
                        carrusel.contains(
                            evento.relatedTarget
                        )
                    ) {

                        return;

                    }

                    pausadoPorInteraccion =
                        false;

                    iniciar();

                }
            );


            /*
             * Flechas del teclado
             */

            carrusel.addEventListener(
                "keydown",
                function (evento) {

                    if (
                        evento.key
                        ===
                        "ArrowLeft"
                    ) {

                        evento.preventDefault();

                        mostrar(
                            indiceActual
                            -
                            1
                        );

                        reiniciar();

                    }

                    if (
                        evento.key
                        ===
                        "ArrowRight"
                    ) {

                        evento.preventDefault();

                        mostrar(
                            indiceActual
                            +
                            1
                        );

                        reiniciar();

                    }

                }
            );


            /*
             * Pausar cuando la pestaña no está visible
             */

            document.addEventListener(
                "visibilitychange",
                function () {

                    if (document.hidden) {

                        detener();

                    } else {

                        actualizarReloj();

                        iniciar();

                    }

                }
            );


            /*
             * Deslizamiento táctil
             */

            let inicioToqueX = null;

            carrusel.addEventListener(
                "touchstart",
                function (evento) {

                    inicioToqueX =
                        evento.touches[0]
                            ?.clientX
                        ??
                        null;

                    detener();

                },
                {
                    passive: true
                }
            );

            carrusel.addEventListener(
                "touchend",
                function (evento) {

                    if (
                        inicioToqueX
                        ===
                        null
                    ) {

                        iniciar();

                        return;

                    }

                    const finToqueX =
                        evento.changedTouches[0]
                            ?.clientX
                        ??
                        inicioToqueX;

                    const desplazamiento =
                        finToqueX
                        -
                        inicioToqueX;

                    if (
                        Math.abs(
                            desplazamiento
                        )
                        >=
                        45
                    ) {

                        mostrar(
                            desplazamiento > 0
                                ? indiceActual - 1
                                : indiceActual + 1
                        );

                    }

                    inicioToqueX =
                        null;

                    iniciar();

                },
                {
                    passive: true
                }
            );


            /*
             * Estado inicial
             */

            mostrar(0);

            iniciar();

        }
    );

})();
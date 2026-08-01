(() => {

    "use strict";

    document.addEventListener(
        "DOMContentLoaded",
        function () {

            const botonPassword =
                document.getElementById(
                    "btnMostrarPassword"
                );

            const campoPassword =
                document.getElementById(
                    "password"
                );

            const recordarUsuario =
                document.getElementById(
                    "recordarUsuario"
                );

            const campoUsuario =
                document.getElementById(
                    "usuario"
                );

            const formularioLogin =
                campoUsuario
                    ? campoUsuario.closest("form")
                    : null;


            /*
             * Mostrar u ocultar contraseña
             */
            if (
                botonPassword
                && campoPassword
            ) {

                botonPassword.setAttribute(
                    "aria-label",
                    "Mostrar contraseña"
                );

                botonPassword.setAttribute(
                    "aria-pressed",
                    "false"
                );

                botonPassword.addEventListener(
                    "click",
                    function () {

                        const mostrar =
                            campoPassword.type
                            ===
                            "password";

                        campoPassword.type =
                            mostrar
                                ? "text"
                                : "password";

                        botonPassword.textContent =
                            mostrar
                                ? "Ocultar"
                                : "Ver";

                        botonPassword.setAttribute(
                            "aria-label",
                            mostrar
                                ? "Ocultar contraseña"
                                : "Mostrar contraseña"
                        );

                        botonPassword.setAttribute(
                            "aria-pressed",
                            mostrar
                                ? "true"
                                : "false"
                        );

                        campoPassword.focus();

                    }
                );

            }


            /*
             * Verificar si localStorage está disponible
             */
            function localStorageDisponible() {

                try {

                    const prueba =
                        "__admision_prueba__";

                    window.localStorage.setItem(
                        prueba,
                        "1"
                    );

                    window.localStorage.removeItem(
                        prueba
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
             * Recordar usuario
             */
            if (
                recordarUsuario
                && campoUsuario
                && permiteLocalStorage
            ) {

                try {

                    const usuarioGuardado =
                        window.localStorage.getItem(
                            "admision_usuario"
                        );

                    if (
                        usuarioGuardado
                        && campoUsuario.value.trim()
                        ===
                        ""
                    ) {

                        campoUsuario.value =
                            usuarioGuardado;

                        recordarUsuario.checked =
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
             * Envío seguro del formulario
             */
            if (formularioLogin) {

                const botonEnviar =
                    formularioLogin.querySelector(
                        'button[type="submit"]'
                    );

                formularioLogin.addEventListener(
                    "submit",
                    function () {

                        if (
                            permiteLocalStorage
                            && recordarUsuario
                            && campoUsuario
                        ) {

                            try {

                                if (
                                    recordarUsuario.checked
                                ) {

                                    window.localStorage.setItem(
                                        "admision_usuario",
                                        campoUsuario.value.trim()
                                    );

                                } else {

                                    window.localStorage.removeItem(
                                        "admision_usuario"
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
             * Carrusel de carreras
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

            const puntos =
                Array.from(
                    carrusel.querySelectorAll(
                        ".carousel-dots button"
                    )
                );

            const anterior =
                document.getElementById(
                    "carouselPrevious"
                );

            const siguiente =
                document.getElementById(
                    "carouselNext"
                );


            /*
             * No hay elementos en el carrusel
             */
            if (slides.length === 0) {

                anterior?.remove();
                siguiente?.remove();

                return;

            }


            /*
             * Solo existe una diapositiva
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

                puntos.forEach(
                    function (punto) {
                        punto.remove();
                    }
                );

                return;

            }


            /*
             * Configuración del intervalo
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

            let indice = 0;

            let temporizador = null;

            let pausadoPorUsuario = false;


            /*
             * Mostrar una diapositiva
             */
            function mostrar(nuevoIndice) {

                if (
                    !Number.isFinite(
                        nuevoIndice
                    )
                ) {
                    return;
                }

                indice =
                    (
                        nuevoIndice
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
                            indice;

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

                    }
                );

                puntos.forEach(
                    function (
                        punto,
                        posicion
                    ) {

                        const activo =
                            posicion
                            ===
                            indice;

                        punto.classList.toggle(
                            "active",
                            activo
                        );

                        punto.setAttribute(
                            "aria-current",
                            activo
                                ? "true"
                                : "false"
                        );

                        punto.setAttribute(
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

                if (temporizador !== null) {

                    window.clearInterval(
                        temporizador
                    );

                    temporizador =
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
                    || pausadoPorUsuario
                ) {
                    return;
                }

                temporizador =
                    window.setInterval(
                        function () {

                            mostrar(
                                indice + 1
                            );

                        },
                        intervalo
                    );

            }


            /*
             * Reiniciar después de navegación manual
             */
            function reiniciar() {

                pausadoPorUsuario =
                    false;

                iniciar();

            }


            /*
             * Botones anterior y siguiente
             */
            if (anterior) {

                anterior.setAttribute(
                    "aria-label",
                    "Carrera anterior"
                );

                anterior.addEventListener(
                    "click",
                    function () {

                        mostrar(
                            indice - 1
                        );

                        reiniciar();

                    }
                );

            }

            if (siguiente) {

                siguiente.setAttribute(
                    "aria-label",
                    "Carrera siguiente"
                );

                siguiente.addEventListener(
                    "click",
                    function () {

                        mostrar(
                            indice + 1
                        );

                        reiniciar();

                    }
                );

            }


            /*
             * Indicadores del carrusel
             */
            puntos.forEach(
                function (
                    punto,
                    posicion
                ) {

                    punto.addEventListener(
                        "click",
                        function () {

                            const posicionIndicada =
                                Number(
                                    punto.dataset.slide
                                );

                            mostrar(
                                Number.isFinite(
                                    posicionIndicada
                                )
                                    ? posicionIndicada
                                    : posicion
                            );

                            reiniciar();

                        }
                    );

                }
            );


            /*
             * Pausar con el mouse
             */
            carrusel.addEventListener(
                "mouseenter",
                function () {

                    pausadoPorUsuario =
                        true;

                    detener();

                }
            );

            carrusel.addEventListener(
                "mouseleave",
                function () {

                    pausadoPorUsuario =
                        false;

                    iniciar();

                }
            );


            /*
             * Pausar al recibir foco con teclado
             */
            carrusel.addEventListener(
                "focusin",
                function () {

                    pausadoPorUsuario =
                        true;

                    detener();

                }
            );

            carrusel.addEventListener(
                "focusout",
                function (evento) {

                    if (
                        carrusel.contains(
                            evento.relatedTarget
                        )
                    ) {
                        return;
                    }

                    pausadoPorUsuario =
                        false;

                    iniciar();

                }
            );


            /*
             * Navegación por teclado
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
                            indice - 1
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
                            indice + 1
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

                        iniciar();

                    }

                }
            );


            /*
             * Soporte táctil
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
                                ? indice - 1
                                : indice + 1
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
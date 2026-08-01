document.addEventListener("DOMContentLoaded", function () {

    const tablas =
        document.querySelectorAll(".datatable");

    tablas.forEach(function (tabla) {

        if (
            window.jQuery
            && $.fn.DataTable
            && !$.fn.DataTable.isDataTable(tabla)
        ) {

            $(tabla).DataTable({

                pageLength: 10,

                responsive: true,

                stateSave: true,

                autoWidth: false,

                language: {
                    url:
                        "https://cdn.datatables.net/"
                        + "plug-ins/1.13.8/i18n/"
                        + "es-ES.json"
                }

            });

        }

    });


    const formulariosEliminar =
        document.querySelectorAll(
            ".form-eliminar"
        );

    formulariosEliminar.forEach(
        function (formulario) {

            formulario.addEventListener(
                "submit",
                function (evento) {

                    evento.preventDefault();

                    if (
                        typeof Swal
                        ===
                        "undefined"
                    ) {

                        const confirmar =
                            window.confirm(
                                "¿Está seguro de eliminar este registro? "
                                + "Esta acción no se puede deshacer."
                            );

                        if (confirmar) {
                            formulario.submit();
                        }

                        return;
                    }

                    Swal.fire({

                        title:
                            "¿Está seguro?",

                        text:
                            "Esta acción no se puede deshacer.",

                        icon:
                            "warning",

                        showCancelButton:
                            true,

                        confirmButtonText:
                            "Sí, eliminar",

                        cancelButtonText:
                            "Cancelar",

                        confirmButtonColor:
                            "#dc3545",

                        cancelButtonColor:
                            "#6c757d",

                        focusCancel:
                            true,

                        allowOutsideClick:
                            false

                    }).then(
                        function (resultado) {

                            if (
                                resultado.isConfirmed
                            ) {

                                formulario.submit();

                            }

                        }
                    );

                }
            );

        }
    );

});
// V8 final: modo oscuro persistente y notificaciones periódicas.
(function(){
 const root=document.documentElement; const saved=localStorage.getItem('tema')||'light'; root.setAttribute('data-bs-theme',saved);
 const b=document.createElement('button'); b.type='button'; b.className='btn btn-primary shadow theme-toggle'; b.setAttribute('aria-label','Cambiar modo de color'); b.innerHTML=saved==='dark'?'☀️':'🌙';
 b.onclick=()=>{const n=root.getAttribute('data-bs-theme')==='dark'?'light':'dark';root.setAttribute('data-bs-theme',n);localStorage.setItem('tema',n);b.innerHTML=n==='dark'?'☀️':'🌙';};document.body.appendChild(b);
 const base=(document.querySelector('script[src*="assets/js/app.js"]')?.src||'').split('assets/js/app.js')[0];
 async function revisar(){try{const r=await fetch(base+'api/notificaciones.php',{credentials:'same-origin'});if(!r.ok)return;const d=await r.json();if(d.ok&&d.items&&d.items.length&&window.Swal){const x=d.items[0];Swal.fire({toast:true,position:'top-end',icon:'info',title:x.titulo,text:x.mensaje,showConfirmButton:false,timer:6000});}}catch(e){}}
 setTimeout(revisar,1500);setInterval(revisar,60000);
})();

/* V9.5: selector persistente de tema */
(() => {
    const root = document.documentElement;
    const saved = localStorage.getItem('admision-theme') || 'light';
    root.dataset.theme = saved;

    const refreshIcon = () => {
        const icon = document.querySelector('#themeToggle i');
        if (!icon) return;
        icon.className = root.dataset.theme === 'dark'
            ? 'fa-solid fa-sun'
            : 'fa-solid fa-moon';
    };

    document.addEventListener('DOMContentLoaded', () => {
        refreshIcon();
        document.getElementById('themeToggle')?.addEventListener('click', () => {
            root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('admision-theme', root.dataset.theme);
            refreshIcon();
        });
    });
})();

<!-- Pie de página común. -->
<footer class="site-footer"><span>&copy; <?=date("Y")?> VentasHLG</span><span>Autor: Radel Lázaro Sarmiento Hernández</span></footer>

<style>
/* Acceso rápido al inicio sin interferir con la restauración del scroll. */
#ventashlg-volver-arriba {
    position: fixed;
    right: 22px;
    bottom: 22px;
    z-index: 9999;
    width: 46px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(255,255,255,.55);
    border-radius: 50%;
    background: #245b91;
    color: #fff;
    font-size: 27px;
    line-height: 1;
    box-shadow: 0 4px 14px rgba(20,48,78,.25);
    cursor: pointer;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transform: translateY(8px);
    transition: opacity .2s ease, transform .2s ease, visibility .2s ease, background .2s ease;
}
#ventashlg-volver-arriba.visible {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transform: translateY(0);
}
#ventashlg-volver-arriba:hover {
    background: #173f69;
}
#ventashlg-volver-arriba:focus-visible {
    outline: 3px solid #8fc5ff;
    outline-offset: 3px;
}
@media (max-width: 600px) {
    #ventashlg-volver-arriba {
        right: 15px;
        bottom: 15px;
        width: 43px;
        height: 43px;
    }
}
</style>
<button type="button" id="ventashlg-volver-arriba" aria-label="Volver al principio" title="Volver al principio">↑</button>

<script>
/* Restaurar la posición vertical al recargar o volver a la misma página. */
(function () {
    try {
        if ("scrollRestoration" in history) history.scrollRestoration = "manual";
        const clave = "ventashlg-scroll:" + location.pathname + location.search;
        const botonArriba = document.getElementById("ventashlg-volver-arriba");
        function actualizarBoton() {
            if (botonArriba) botonArriba.classList.toggle("visible", window.scrollY > 300);
        }
        if (botonArriba) {
            botonArriba.addEventListener("click", function () {
                sessionStorage.setItem(clave, "0");
                window.scrollTo({ top: 0, behavior: "smooth" });
            });
        }
        actualizarBoton();

        // En inicio de sesión y registro, un error de validación debe quedar visible
        // arriba del formulario; en ese caso no restauramos el scroll anterior.
        const errorFormulario = document.body.classList.contains("login-body")
            && document.querySelector(".login-container .error");
        if (errorFormulario) {
            sessionStorage.removeItem(clave);
            window.scrollTo(0, 0);
        }

        const posicionGuardada = errorFormulario ? null : sessionStorage.getItem(clave);
        if (posicionGuardada !== null) {
            const y = Number(posicionGuardada);
            if (Number.isFinite(y) && y >= 0) {
                requestAnimationFrame(function () {
                    window.scrollTo(0, y);
                    requestAnimationFrame(function () { window.scrollTo(0, y); });
                });
            }
        }
        function guardarPosicion() {
            sessionStorage.setItem(clave, String(window.scrollY || window.pageYOffset || 0));
        }

        // Al abrir la conversación desde la lista de usuarios, la URL cambia
        // (se añade otro ID). Guardamos también la posición para esa URL destino.
        document.addEventListener("click", function (evento) {
            const enlace = evento.target.closest("a[href]");
            if (!enlace) return;
            try {
                const destino = new URL(enlace.href, location.href);
                if (destino.origin !== location.origin ||
                    destino.pathname !== location.pathname ||
                    !destino.pathname.endsWith("/mi_cuenta.php") ||
                    destino.searchParams.get("tab") !== "mensajes" ||
                    (!destino.searchParams.has("conversacion") && !destino.searchParams.has("para"))) {
                    return;
                }
                const y = String(window.scrollY || window.pageYOffset || 0);
                sessionStorage.setItem(clave, y);
                sessionStorage.setItem("ventashlg-scroll:" + destino.pathname + destino.search, y);
            } catch (error) {
                // Si el enlace no puede interpretarse, continúa la navegación normal.
            }
        });

        window.addEventListener("pagehide", guardarPosicion);
        window.addEventListener("beforeunload", guardarPosicion);
        window.addEventListener("scroll", function () {
            actualizarBoton();
            if (window.__ventasHLGScrollSaveTimer) clearTimeout(window.__ventasHLGScrollSaveTimer);
            window.__ventasHLGScrollSaveTimer = setTimeout(guardarPosicion, 120);
        }, { passive: true });
    } catch (error) {
        /* Si el navegador bloquea sessionStorage, se conserva el comportamiento normal. */
    }
})();
</script>

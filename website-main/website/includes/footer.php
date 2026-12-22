<!-- Pie de página común. -->
<footer class="site-footer"><span>&copy; <?=date("Y")?> VentasHLG</span><span>Autor: Radel Lázaro Sarmiento Hernández</span></footer>

<script>
/* Restaurar la posición vertical al recargar o volver a la misma página. */
(function () {
    try {
        if ("scrollRestoration" in history) history.scrollRestoration = "manual";
        const clave = "ventashlg-scroll:" + location.pathname + location.search;
        const posicionGuardada = sessionStorage.getItem(clave);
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
        window.addEventListener("pagehide", guardarPosicion);
        window.addEventListener("beforeunload", guardarPosicion);
        window.addEventListener("scroll", function () {
            if (window.__ventasHLGScrollSaveTimer) clearTimeout(window.__ventasHLGScrollSaveTimer);
            window.__ventasHLGScrollSaveTimer = setTimeout(guardarPosicion, 120);
        }, { passive: true });
    } catch (error) {
        /* Si el navegador bloquea sessionStorage, se conserva el comportamiento normal. */
    }
})();
</script>

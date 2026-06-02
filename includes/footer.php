<footer class="main-footer">
    <span>
        © <?= date('Y') ?> ecomPruebas. Todos los derechos reservados.
    </span>
    <span>
        Herramienta interna propiedad de Aleli.
    </span>
</footer>

<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const appLayout = document.querySelector('.app-layout');

    if (sidebarToggle && appLayout) {
        sidebarToggle.addEventListener('click', function () {
            appLayout.classList.toggle('sidebar-collapsed');
        });
    }
</script>
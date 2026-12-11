<?php
// Barra de navegacion compartida
$currentPage = strtolower(basename($_SERVER['PHP_SELF'] ?? 'index.php'));
$isIndex = ($currentPage === 'index.php');
$adminUser = function_exists('current_admin') ? current_admin() : null;
?>
<header class="site-navbar">
    <div class="nav-inner">
        <a href="index.php" class="nav-brand">
            <span class="brand-mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>ConviveSeguro</strong>
                <small>Prevención del Bullying</small>
            </span>
        </a>

        <nav class="nav-links" id="siteNavLinks" aria-label="Navegación principal">
            <a href="<?= $isIndex ? '#que-es' : 'index.php#que-es' ?>" class="<?= $isIndex ? 'nav-scroll-link' : '' ?>">¿Qué es?</a>
            <a href="<?= $isIndex ? '#tipos' : 'index.php#tipos' ?>" class="<?= $isIndex ? 'nav-scroll-link' : '' ?>">Tipos</a>
            <a href="<?= $isIndex ? '#que-hacer' : 'index.php#que-hacer' ?>" class="<?= $isIndex ? 'nav-scroll-link' : '' ?>">Cómo actuar</a>
            <a href="contacto.php" class="<?= $currentPage === 'contacto.php' ? 'active' : '' ?>">Encuesta</a>
            <a href="datos.php" class="<?= $currentPage === 'datos.php' ? 'active' : '' ?>">Resultados</a>
        </nav>

        <div class="nav-actions">
            <?php if ($adminUser): ?>
                <a href="dashboard.php" class="btn-nav-admin <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <span class="dot-online"></span> Dashboard
                </a>
            <?php else: ?>
                <a href="login.php" class="btn-nav-admin <?= $currentPage === 'login.php' ? 'active' : '' ?>">
                    Admin
                </a>
            <?php endif; ?>

            <button type="button" class="nav-toggle" id="navToggleBtn" aria-label="Abrir menú" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>
<script>
(function() {
    const toggle = document.getElementById('navToggleBtn');
    const links = document.getElementById('siteNavLinks');
    if (!toggle || !links) return;

    function cerrarMenu() {
        links.classList.remove('is-open');
        toggle.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', () => {
        const open = links.classList.toggle('is-open');
        toggle.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    links.querySelectorAll('a').forEach(a => a.addEventListener('click', cerrarMenu));

    document.addEventListener('click', (e) => {
        if (!links.contains(e.target) && !toggle.contains(e.target)) {
            cerrarMenu();
        }
    });
})();
</script>

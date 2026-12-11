<?php
// Pie de pagina comun
$isIndexPage = (strtolower(basename($_SERVER['PHP_SELF'] ?? '')) === 'index.php');
?>
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <strong>ConviveSeguro</strong>
            <span>Proyecto Escolar de Prevención del Bullying · CBTis 49 · Grupo 5sF</span>
        </div>
        <div class="footer-links">
            <a href="index.php">Inicio</a>
            <a href="contacto.php">Encuesta</a>
            <a href="datos.php">Resultados</a>
            <a href="login.php">Administración</a>
            <?php if ($isIndexPage): ?>
                <a href="juego.php" class="secret-emoji-btn" aria-label="Modo especial" title="✨">🕹️</a>
            <?php endif; ?>
        </div>
    </div>
</footer>

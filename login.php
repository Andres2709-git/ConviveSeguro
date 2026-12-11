<?php
require_once __DIR__ . '/db.php';

ensure_default_admin($pdo);

if (current_admin() !== null) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$info = '';
$ultimoUsuario = '';

$expired = filter_input(INPUT_GET, 'expired', FILTER_VALIDATE_INT);
$loggedOut = filter_input(INPUT_GET, 'logged_out', FILTER_VALIDATE_INT);

if ($expired === 1) {
    $info = 'Inicia sesión como administrador para acceder al Dashboard.';
} elseif ($loggedOut === 1) {
    $info = 'Sesión cerrada correctamente.';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrfPost = filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW);
    if (!verify_csrf(is_string($csrfPost) ? $csrfPost : '')) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo nuevamente.';
    } else {
        $rawUser = filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW);
        $rawPass = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

        $ultimoUsuario = sanitize_text(is_string($rawUser) ? $rawUser : '', 120, false);
        $password = is_string($rawPass) ? $rawPass : '';

        $res = login_admin($pdo, $ultimoUsuario, $password);
        if ($res['ok']) {
            header('Location: dashboard.php');
            exit;
        }
        $error = $res['error'] ?? 'No se pudo iniciar sesión.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Acceso administrativo del proyecto ConviveSeguro.">
    <title>Acceso Administrativo · ConviveSeguro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=5.0">
</head>
<body>

    <?php require __DIR__ . '/navbar.php'; ?>

    <main>
        <div class="login-shell">
            <section class="glass-section login-card">
                <div class="login-icon-badge" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>

                <div style="text-align: center; margin-bottom: 24px;">
                    <span class="section-kicker">Panel de Administración</span>
                    <h1 style="font-size: 1.65rem; font-weight: 800; margin-bottom: 6px;">Iniciar Sesión</h1>
                    <p style="font-size: 0.9rem; margin-bottom: 0;">Administra las encuestas web, propuestas y puntuaciones registradas.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
                <?php elseif ($info !== ''): ?>
                    <div class="alert alert-info" role="status"><?= e($info) ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" autocomplete="on">
                    <?= csrf_field() ?>

                    <div class="field-group">
                        <label for="username">Usuario o Nombre de Administrador</label>
                        <input type="text" id="username" name="username" required maxlength="120"
                            autocomplete="username"
                            value="<?= e($ultimoUsuario) ?>"
                            placeholder="Ej: Andres Alejandro Zaldaña Arambula">
                    </div>

                    <div class="field-group">
                        <label for="password">Contraseña</label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" required maxlength="128"
                                autocomplete="current-password"
                                placeholder="Ingresa tu contraseña...">
                            <button type="button" class="toggle-pass-btn" id="togglePassBtn" aria-label="Mostrar u ocultar contraseña">👁️</button>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="width: 100%; margin-top: 6px;">
                        Acceder al Dashboard →
                    </button>
                </form>

                <div style="text-align: center; margin-top: 20px; font-size: 0.84rem; color: var(--text-subtle);">
                    <a href="index.php">← Volver a la página principal</a>
                </div>
            </section>
        </div>
    </main>

    <?php require __DIR__ . '/footer.php'; ?>
    <script defer src="js/animaciones.js?v=5.0"></script>

    <script>
    (function() {
        const btn = document.getElementById('togglePassBtn');
        const input = document.getElementById('password');
        if (!btn || !input) return;

        btn.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? '🙈' : '👁️';
        });
    })();
    </script>
</body>
</html>

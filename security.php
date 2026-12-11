<?php
// Funciones de seguridad, validacion, CSRF y sesiones de administrador

if (!defined('APP_SECURITY_LOADED')) {
    define('APP_SECURITY_LOADED', true);
}

function send_security_headers(): void {
    if (headers_sent() || PHP_SAPI === 'cli') {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self';");
}

function start_secure_session(): void {
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (int)($_SERVER['SERVER_PORT'] ?? 80) === 443 ||
        strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// Escapa cualquier texto antes de imprimirlo en HTML para evitar XSS
function e(?string $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Limpia texto libre quitando etiquetas HTML y caracteres de control
function sanitize_text(?string $value, int $maxLength = 255, bool $allowNewlines = false): string {
    $str = (string)($value ?? '');

    if ($allowNewlines) {
        $str = str_replace(["\r\n", "\r"], "\n", $str);
        $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str) ?? '';
    } else {
        $str = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $str) ?? '';
    }

    $str = strip_tags($str);

    if (!$allowNewlines) {
        $str = preg_replace('/\s+/u', ' ', $str) ?? '';
    } else {
        $str = preg_replace('/[ \t]+/u', ' ', $str) ?? '';
        $str = preg_replace("/\n{3,}/", "\n\n", $str) ?? '';
    }

    $str = trim($str);

    if ($maxLength > 0 && mb_strlen($str, 'UTF-8') > $maxLength) {
        $str = mb_substr($str, 0, $maxLength, 'UTF-8');
    }

    return $str;
}

// Valida enteros dentro de un rango usando filter_var
function sanitize_int($value, int $min = 0, int $max = PHP_INT_MAX): int {
    $validated = filter_var($value, FILTER_VALIDATE_INT);
    if ($validated === false) {
        return $min;
    }
    if ($validated < $min) return $min;
    if ($validated > $max) return $max;
    return $validated;
}

// Valida correo electronico opcional con filter_var
function validate_optional_email(?string $value): array {
    $clean = trim((string)($value ?? ''));
    if ($clean === '') {
        return ['ok' => true, 'value' => null];
    }
    if (mb_strlen($clean, 'UTF-8') > 120) {
        return ['ok' => false, 'error' => 'El correo electronico es demasiado largo.'];
    }
    $valid = filter_var($clean, FILTER_VALIDATE_EMAIL);
    if ($valid === false) {
        return ['ok' => false, 'error' => 'El formato del correo electronico no es valido.'];
    }
    return ['ok' => true, 'value' => $valid];
}

// Evita formulas peligrosas al exportar archivos CSV
function csv_safe_cell(?string $value): string {
    $str = (string)($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
        return "'" . $str;
    }
    return $str;
}

function csrf_token(): string {
    if (PHP_SAPI === 'cli') {
        return 'cli-token';
    }
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool {
    if (PHP_SAPI === 'cli') {
        return true;
    }
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Crea la cuenta admin inicial solo si la tabla admins esta vacia (se llama en login.php)
function ensure_default_admin(?PDO $pdo): void {
    if (!$pdo) {
        return;
    }
    try {
        $total = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
        if ($total === 0) {
            $hash = password_hash('AndresAdmin2026!', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (username, nombre_completo, password_hash, rol) VALUES (:username, :nombre, :hash, 'admin')");
            $stmt->execute([
                ':username' => 'Andres Alejandro Zaldaña Arambula',
                ':nombre'   => 'Andres Alejandro Zaldaña Arambula',
                ':hash'     => $hash,
            ]);
        }
    } catch (Throwable $e) {
        error_log('Error al verificar admin inicial: ' . $e->getMessage());
    }
}

function current_admin(): ?array {
    if (PHP_SAPI === 'cli') {
        return null;
    }
    start_secure_session();
    if (empty($_SESSION['admin_auth']) || !is_array($_SESSION['admin_auth'])) {
        return null;
    }

    $timeout = 1800; // 30 minutos
    $lastActivity = (int)($_SESSION['admin_last_activity'] ?? 0);
    if ($lastActivity > 0 && (time() - $lastActivity) > $timeout) {
        logout_admin();
        return null;
    }

    $_SESSION['admin_last_activity'] = time();
    return $_SESSION['admin_auth'];
}

function require_admin(): array {
    $admin = current_admin();
    if ($admin === null) {
        header('Location: login.php?expired=1');
        exit;
    }
    return $admin;
}

function login_admin(?PDO $pdo, string $identifier, string $password): array {
    start_secure_session();

    $now = time();
    $attempts = (int)($_SESSION['login_attempts'] ?? 0);
    $lockUntil = (int)($_SESSION['login_lock_until'] ?? 0);

    if ($lockUntil > $now) {
        $wait = $lockUntil - $now;
        return [
            'ok' => false,
            'error' => "Demasiados intentos fallidos. Espera {$wait} segundos para volver a intentar."
        ];
    }

    if (!$pdo) {
        return [
            'ok' => false,
            'error' => 'No hay conexion con la base de datos en este momento.'
        ];
    }

    $cleanUser = sanitize_text($identifier, 120, false);
    if ($cleanUser === '' || $password === '') {
        return [
            'ok' => false,
            'error' => 'Ingresa tu usuario y contraseña.'
        ];
    }

    try {
        $stmt = $pdo->prepare("SELECT id, username, nombre_completo, password_hash, rol FROM admins WHERE LOWER(username) = LOWER(:u1) OR LOWER(nombre_completo) = LOWER(:u2) LIMIT 1");
        $stmt->execute([':u1' => $cleanUser, ':u2' => $cleanUser]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row && in_array(mb_strtolower($cleanUser, 'UTF-8'), ['andres', 'andres2709', 'andres.zaldana'], true)) {
            $stmtAlias = $pdo->prepare("SELECT id, username, nombre_completo, password_hash, rol FROM admins WHERE LOWER(nombre_completo) LIKE :prefix LIMIT 1");
            $stmtAlias->execute([':prefix' => 'andres alejandro%']);
            $row = $stmtAlias->fetch(PDO::FETCH_ASSOC);
        }

        if ($row && password_verify($password, $row['password_hash'])) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_lock_until'] = 0;

            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $update = $pdo->prepare("UPDATE admins SET ultimo_acceso = NOW() WHERE id = :id");
            $update->execute([':id' => (int)$row['id']]);

            $adminData = [
                'id' => (int)$row['id'],
                'username' => $row['username'],
                'nombre_completo' => $row['nombre_completo'],
                'rol' => $row['rol'],
            ];
            $_SESSION['admin_auth'] = $adminData;
            $_SESSION['admin_last_activity'] = $now;

            return ['ok' => true, 'admin' => $adminData];
        }
    } catch (Throwable $e) {
        error_log('Error en login_admin: ' . $e->getMessage());
        return [
            'ok' => false,
            'error' => 'Error interno al verificar credenciales.'
        ];
    }

    $attempts++;
    $_SESSION['login_attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION['login_lock_until'] = $now + 60;
        $_SESSION['login_attempts'] = 0;
    }

    return [
        'ok' => false,
        'error' => 'Usuario o contraseña incorrectos.'
    ];
}

function logout_admin(): void {
    start_secure_session();
    unset($_SESSION['admin_auth'], $_SESSION['admin_last_activity']);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

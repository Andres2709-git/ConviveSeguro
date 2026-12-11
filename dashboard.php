<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/survey_config.php';

$admin = require_admin();
$schema = get_survey_schema();
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE;

$activeTab = sanitize_text(filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW) ?: 'surveys', 20, false);
if (!in_array($activeTab, ['surveys', 'scores', 'camarun', 'account'], true)) {
    $activeTab = 'surveys';
}

$flashMsg = $_SESSION['dash_flash_msg'] ?? '';
$flashType = $_SESSION['dash_flash_type'] ?? '';
unset($_SESSION['dash_flash_msg'], $_SESSION['dash_flash_type']);

function redirect_dash(string $tab, string $msg, string $type = 'success'): void {
    $_SESSION['dash_flash_msg'] = $msg;
    $_SESSION['dash_flash_type'] = $type;
    header('Location: dashboard.php?tab=' . urlencode($tab));
    exit;
}

// Acciones administrativas protegidas con CSRF y sentencias preparadas
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrfPost = filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW);
    if (!verify_csrf(is_string($csrfPost) ? $csrfPost : '')) {
        redirect_dash($activeTab, 'Token CSRF inválido. Recarga la página e inténtalo de nuevo.', 'error');
    }

    $action = sanitize_text(filter_input(INPUT_POST, 'action', FILTER_UNSAFE_RAW) ?: '', 40, false);

    if ($action === 'logout') {
        logout_admin();
        header('Location: login.php?logged_out=1');
        exit;
    }

    if (!$pdo) {
        redirect_dash($activeTab, 'No hay conexión activa con MySQL.', 'error');
    }

    try {
        if ($action === 'delete_survey') {
            $id = sanitize_int($_POST['id'] ?? 0, 1);
            $stmt = $pdo->prepare("DELETE FROM encuesta_bullying WHERE id = :id");
            $stmt->execute([':id' => $id]);
            redirect_dash('surveys', $stmt->rowCount() > 0 ? "Registro #{$id} eliminado correctamente." : 'No se encontró el registro.', $stmt->rowCount() > 0 ? 'success' : 'error');
        }

        if ($action === 'update_survey') {
            $id = sanitize_int($_POST['id'] ?? 0, 1);
            $res = validate_and_sanitize_survey_post($_POST);
            if (!$res['ok']) {
                redirect_dash('surveys', $res['error'], 'error');
            }
            $v = $res['data'];
            $sql = "UPDATE encuesta_bullying SET
                nombre_participante = :nombre_participante,
                correo_contacto = :correo_contacto,
                edad = :edad,
                sexo = :sexo,
                sabe_bullying = :sabe_bullying,
                escuchado_bullying = :escuchado_bullying,
                es_problema = :es_problema,
                tipos_bullying = :tipos_bullying,
                frecuencia = :frecuencia,
                apodos_bullying = :apodos_bullying,
                afecta_rendimiento = :afecta_rendimiento,
                causa_emocionales = :causa_emocionales,
                ha_presenciado = :ha_presenciado,
                sabe_que_hacer = :sabe_que_hacer,
                a_quien_acudir = :a_quien_acudir,
                maestros_actuan = :maestros_actuan,
                victimas_apoyo = :victimas_apoyo,
                redes_aumentan = :redes_aumentan,
                visto_ciberbullying = :visto_ciberbullying,
                orientacion_psicologica = :orientacion_psicologica,
                sanciones_ayudan = :sanciones_ayudan,
                mas_campanas = :mas_campanas,
                participaria = :participaria,
                propuesta = :propuesta
                WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombre_participante' => $v['nombre_participante'] !== '' ? $v['nombre_participante'] : null,
                ':correo_contacto' => $v['correo_contacto'],
                ':edad' => $v['edad'],
                ':sexo' => $v['sexo'],
                ':sabe_bullying' => $v['sabe_bullying'],
                ':escuchado_bullying' => $v['escuchado_bullying'],
                ':es_problema' => $v['es_problema'],
                ':tipos_bullying' => $v['tipos_bullying'],
                ':frecuencia' => $v['frecuencia'],
                ':apodos_bullying' => $v['apodos_bullying'],
                ':afecta_rendimiento' => $v['afecta_rendimiento'],
                ':causa_emocionales' => $v['causa_emocionales'],
                ':ha_presenciado' => $v['ha_presenciado'],
                ':sabe_que_hacer' => $v['sabe_que_hacer'],
                ':a_quien_acudir' => $v['a_quien_acudir'],
                ':maestros_actuan' => $v['maestros_actuan'],
                ':victimas_apoyo' => $v['victimas_apoyo'],
                ':redes_aumentan' => $v['redes_aumentan'],
                ':visto_ciberbullying' => $v['visto_ciberbullying'],
                ':orientacion_psicologica' => $v['orientacion_psicologica'],
                ':sanciones_ayudan' => $v['sanciones_ayudan'],
                ':mas_campanas' => $v['mas_campanas'],
                ':participaria' => $v['participaria'],
                ':propuesta' => $v['propuesta'],
                ':id' => $id,
            ]);
            redirect_dash('surveys', "Encuesta #{$id} actualizada correctamente.");
        }

        if ($action === 'delete_score') {
            $id = sanitize_int($_POST['id'] ?? 0, 1);
            $stmt = $pdo->prepare("DELETE FROM puntuaciones_juego WHERE id = :id");
            $stmt->execute([':id' => $id]);
            redirect_dash('scores', $stmt->rowCount() > 0 ? "Puntuación #{$id} eliminada." : 'No se encontró la puntuación.', $stmt->rowCount() > 0 ? 'success' : 'error');
        }

        if ($action === 'update_score') {
            $id = sanitize_int($_POST['id'] ?? 0, 1);
            $nombre = sanitize_text($_POST['nombre'] ?? '', 35, false);
            $puntos = sanitize_int($_POST['puntuacion'] ?? 0, 0, 99999999);
            if ($nombre === '') {
                redirect_dash('scores', 'El nombre del jugador no puede estar vacío.', 'error');
            }
            $stmt = $pdo->prepare("UPDATE puntuaciones_juego SET nombre = :nombre, puntuacion = :puntuacion WHERE id = :id");
            $stmt->execute([':nombre' => $nombre, ':puntuacion' => $puntos, ':id' => $id]);
            redirect_dash('scores', "Puntuación #{$id} actualizada.");
        }

        if ($action === 'delete_camarun') {
            $id = sanitize_int($_POST['id'] ?? 0, 1);
            $stmt = $pdo->prepare("DELETE FROM puntuaciones_camarun WHERE id = :id");
            $stmt->execute([':id' => $id]);
            redirect_dash('camarun', $stmt->rowCount() > 0 ? "Registro de CamaRUN #{$id} eliminado." : 'No se encontró el registro.', $stmt->rowCount() > 0 ? 'success' : 'error');
        }

        if ($action === 'change_password') {
            $actual = (string)($_POST['current_password'] ?? '');
            $nueva = (string)($_POST['new_password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');

            if (mb_strlen($nueva, 'UTF-8') < 8) {
                redirect_dash('account', 'La nueva contraseña debe tener al menos 8 caracteres.', 'error');
            }
            if ($nueva !== $confirm) {
                redirect_dash('account', 'La confirmación de contraseña no coincide.', 'error');
            }

            $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => (int)$admin['id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || !password_verify($actual, $row['password_hash'])) {
                redirect_dash('account', 'La contraseña actual es incorrecta.', 'error');
            }

            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $up = $pdo->prepare("UPDATE admins SET password_hash = :hash WHERE id = :id");
            $up->execute([':hash' => $hash, ':id' => (int)$admin['id']]);
            redirect_dash('account', 'Contraseña actualizada con éxito.');
        }

        if ($action === 'create_admin') {
            $username = sanitize_text($_POST['new_username'] ?? '', 80, false);
            $nombre = sanitize_text($_POST['new_fullname'] ?? '', 120, false);
            $pass = (string)($_POST['new_admin_password'] ?? '');

            if ($username === '' || $nombre === '' || mb_strlen($pass, 'UTF-8') < 8) {
                redirect_dash('account', 'Completa usuario, nombre y una contraseña de al menos 8 caracteres.', 'error');
            }
            if (preg_match('/^[\p{L}\p{N}._\-\s]{3,80}$/u', $username) !== 1) {
                redirect_dash('account', 'El nombre de usuario tiene caracteres no válidos.', 'error');
            }

            $check = $pdo->prepare("SELECT id FROM admins WHERE LOWER(username) = LOWER(:u) LIMIT 1");
            $check->execute([':u' => $username]);
            if ($check->fetch()) {
                redirect_dash('account', 'Ese nombre de usuario ya existe.', 'error');
            }

            $ins = $pdo->prepare("INSERT INTO admins (username, nombre_completo, password_hash, rol) VALUES (:u, :n, :h, 'admin')");
            $ins->execute([
                ':u' => $username,
                ':n' => $nombre,
                ':h' => password_hash($pass, PASSWORD_DEFAULT),
            ]);
            redirect_dash('account', "Administrador '{$nombre}' agregado correctamente.");
        }
    } catch (Throwable $e) {
        error_log('Dashboard POST error: ' . $e->getMessage());
        redirect_dash($activeTab, 'Ocurrió un error al procesar la operación.', 'error');
    }
}

// Filtros seguros para encuestas
$searchQ = sanitize_text(filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW) ?: '', 80, false);
$filterSexo = sanitize_text(filter_input(INPUT_GET, 'sexo', FILTER_UNSAFE_RAW) ?: '', 30, false);
$allowedSexes = $schema['sexo']['options'];
if ($filterSexo !== '' && !in_array($filterSexo, $allowedSexes, true)) {
    $filterSexo = '';
}

$whereParts = [];
$params = [];
if ($searchQ !== '') {
    $whereParts[] = "(COALESCE(nombre_participante, '') LIKE :q1 OR COALESCE(propuesta, '') LIKE :q2 OR a_quien_acudir LIKE :q3 OR tipos_bullying LIKE :q4)";
    $likeVal = '%' . $searchQ . '%';
    $params[':q1'] = $likeVal;
    $params[':q2'] = $likeVal;
    $params[':q3'] = $likeVal;
    $params[':q4'] = $likeVal;
}
if ($filterSexo !== '') {
    $whereParts[] = "sexo = :sexo";
    $params[':sexo'] = $filterSexo;
}
$whereSql = $whereParts ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

// Exportacion CSV para el admin autenticado
if (filter_input(INPUT_GET, 'export', FILTER_UNSAFE_RAW) === 'csv' && $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM encuesta_bullying {$whereSql} ORDER BY id DESC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="encuestas_web_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        $headers = ['ID', 'Fecha Registro', 'Participante', 'Correo', 'Edad', 'Sexo'];
        foreach ($schema as $key => $meta) {
            if ($key === 'sexo') continue;
            $headers[] = $meta['short'] ?? $meta['label'];
        }
        $headers[] = 'Propuesta';
        fputcsv($out, $headers);

        foreach ($rows as $r) {
            $line = [
                csv_safe_cell((string)$r['id']),
                csv_safe_cell((string)($r['fecha_registro'] ?? '')),
                csv_safe_cell((string)($r['nombre_participante'] ?? 'Anónimo')),
                csv_safe_cell((string)($r['correo_contacto'] ?? '')),
                csv_safe_cell((string)($r['edad'] ?? '')),
                csv_safe_cell((string)($r['sexo'] ?? '')),
            ];
            foreach ($schema as $key => $meta) {
                if ($key === 'sexo') continue;
                $line[] = csv_safe_cell((string)($r[$key] ?? ''));
            }
            $line[] = csv_safe_cell((string)($r['propuesta'] ?? ''));
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    } catch (Throwable $e) {
        error_log('Error al exportar CSV: ' . $e->getMessage());
    }
}

$xlsx = read_xlsx_survey(__DIR__);
$totalXlsx = count($xlsx['rows']);

$encuestasWeb = [];
$puntuaciones = [];
$puntuacionesCamarun = [];
$adminsList = [];
$kpiWebTotal = 0;
$kpiProblemaPct = 0;
$kpiCampanasPct = 0;
$kpiTopScore = 0;

if ($pdo) {
    try {
        $stmtList = $pdo->prepare("SELECT * FROM encuesta_bullying {$whereSql} ORDER BY id DESC LIMIT 200");
        $stmtList->execute($params);
        $encuestasWeb = $stmtList->fetchAll(PDO::FETCH_ASSOC);

        $allStats = $pdo->query("SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN es_problema = 'Sí' THEN 1 ELSE 0 END) AS si_problema,
            SUM(CASE WHEN mas_campanas = 'Sí' THEN 1 ELSE 0 END) AS si_campanas
            FROM encuesta_bullying")->fetch(PDO::FETCH_ASSOC);

        $kpiWebTotal = (int)($allStats['total'] ?? 0);
        if ($kpiWebTotal > 0) {
            $kpiProblemaPct = round(((int)$allStats['si_problema'] / $kpiWebTotal) * 100);
            $kpiCampanasPct = round(((int)$allStats['si_campanas'] / $kpiWebTotal) * 100);
        }

        $puntuaciones = $pdo->query("SELECT id, nombre, puntuacion, DATE_FORMAT(fecha, '%d/%m/%Y %H:%i') AS fecha_fmt FROM puntuaciones_juego ORDER BY puntuacion DESC, id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($puntuaciones)) {
            $kpiTopScore = (int)$puntuaciones[0]['puntuacion'];
        }

        try {
            $puntuacionesCamarun = $pdo->query("SELECT id, nombre, modo, puntuacion, rango, DATE_FORMAT(fecha, '%d/%m/%Y %H:%i') AS fecha_fmt FROM puntuaciones_camarun ORDER BY puntuacion DESC, id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $puntuacionesCamarun = [];
        }

        $adminsList = $pdo->query("SELECT id, username, nombre_completo, rol, DATE_FORMAT(ultimo_acceso, '%d/%m/%Y %H:%i') AS ultimo_fmt FROM admins ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Dashboard query error: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panel administrativo para gestionar encuestas y rankings en ConviveSeguro.">
    <title>Dashboard Administrativo · ConviveSeguro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=5.0">
</head>
<body>
    <div class="scroll-progress-bar" id="scrollProgressBar" aria-hidden="true"></div>

    <?php require __DIR__ . '/navbar.php'; ?>

    <div class="page-header">
        <span class="hero-badge">Panel de Control</span>
        <h1>Dashboard de Administración</h1>
        <p>Gestiona, filtra, edita y exporta los datos recopilados en las encuestas web y los rankings de los minijuegos.</p>
    </div>

    <main>
        <div class="dash-header-bar">
            <div class="dash-user-pill">
                <span class="dot-online"></span>
                <span>Conectado como: <strong><?= e($admin['nombre_completo']) ?></strong></span>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="datos.php" class="btn btn-outline btn-sm">Ver gráficas públicas</a>
                <form method="post" action="dashboard.php" style="margin: 0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="btn btn-danger btn-sm">Cerrar sesión</button>
                </form>
            </div>
        </div>

        <?php if ($flashMsg !== ''): ?>
            <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" role="alert">
                <?= e($flashMsg) ?>
            </div>
        <?php endif; ?>

        <?php if (!$pdo): ?>
            <div class="alert alert-error">
                No hay conexión activa con MySQL. Verifica las credenciales en db.php para administrar registros.
            </div>
        <?php endif; ?>

        <div class="stats-banner">
            <div class="stat-card">
                <span class="num"><?= $kpiWebTotal ?></span>
                <span class="label">Encuestas Web (MySQL)</span>
            </div>
            <div class="stat-card">
                <span class="num"><?= $totalXlsx ?></span>
                <span class="label">Encuestas Base (XLSX)</span>
            </div>
            <div class="stat-card">
                <span class="num"><?= $kpiProblemaPct ?>%</span>
                <span class="label">Web: Lo ve como problema</span>
            </div>
            <div class="stat-card">
                <span class="num"><?= $kpiCampanasPct ?>%</span>
                <span class="label">Web: Pide más campañas</span>
            </div>
            <div class="stat-card">
                <span class="num"><?= number_format($kpiTopScore) ?></span>
                <span class="label">Récord Plataformas 67</span>
            </div>
        </div>

        <div class="dash-tabs" role="tablist">
            <button type="button" class="dash-tab-btn <?= $activeTab === 'surveys' ? 'active' : '' ?>" data-tab="surveys">
                📋 Encuestas Web (<?= count($encuestasWeb) ?>)
            </button>
            <button type="button" class="dash-tab-btn <?= $activeTab === 'scores' ? 'active' : '' ?>" data-tab="scores">
                🏆 Plataformas 67 (<?= count($puntuaciones) ?>)
            </button>
            <button type="button" class="dash-tab-btn <?= $activeTab === 'camarun' ? 'active' : '' ?>" data-tab="camarun">
                🦐 CamaRUN (<?= count($puntuacionesCamarun) ?>)
            </button>
            <button type="button" class="dash-tab-btn <?= $activeTab === 'account' ? 'active' : '' ?>" data-tab="account">
                🔐 Cuenta y Seguridad
            </button>
        </div>

        <section class="glass-section dash-panel <?= $activeTab !== 'surveys' ? 'oculto' : '' ?>" id="tab-surveys">
            <div class="section-header-row" style="margin-bottom: 16px;">
                <div>
                    <span class="section-kicker">Base de datos MySQL</span>
                    <h2>Registros de la encuesta web</h2>
                </div>
                <a href="dashboard.php?export=csv&amp;q=<?= urlencode($searchQ) ?>&amp;sexo=<?= urlencode($filterSexo) ?>" class="btn btn-outline btn-sm">
                    ⬇ Exportar CSV
                </a>
            </div>

            <form method="get" action="dashboard.php" class="filter-bar">
                <input type="hidden" name="tab" value="surveys">
                <input type="search" name="q" value="<?= e($searchQ) ?>" placeholder="Buscar por nombre, propuesta o tipo...">
                <select name="sexo">
                    <option value="">Todos los sexos</option>
                    <?php foreach ($allowedSexes as $sx): ?>
                        <option value="<?= e($sx) ?>" <?= $filterSexo === $sx ? 'selected' : '' ?>><?= e($sx) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-glow btn-sm">Filtrar</button>
                <?php if ($searchQ !== '' || $filterSexo !== ''): ?>
                    <a href="dashboard.php?tab=surveys" class="btn btn-outline btn-sm">Limpiar</a>
                <?php endif; ?>
            </form>

            <div class="tabla-scroll">
                <table class="datos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fecha</th>
                            <th>Participante</th>
                            <th>Sexo</th>
                            <th>¿Problema?</th>
                            <th>Frecuencia</th>
                            <th>Tipos conocidos</th>
                            <th>Propuesta</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($encuestasWeb)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 28px;">
                                    No hay encuestas web que coincidan con el filtro actual.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($encuestasWeb as $row): ?>
                                <tr>
                                    <td>#<?= (int)$row['id'] ?></td>
                                    <td><?= e((string)($row['fecha_registro'] ?? '')) ?></td>
                                    <td><strong><?= e(($row['nombre_participante'] ?? '') !== '' ? $row['nombre_participante'] : 'Anónimo') ?></strong></td>
                                    <td><?= e((string)$row['sexo']) ?></td>
                                    <td><?= e((string)$row['es_problema']) ?></td>
                                    <td><?= e((string)$row['frecuencia']) ?></td>
                                    <td><?= e((string)$row['tipos_bullying']) ?></td>
                                    <td style="max-width: 240px; white-space: normal;">
                                        <?= e(mb_strimwidth((string)($row['propuesta'] ?? ''), 0, 90, '...')) ?>
                                    </td>
                                    <td>
                                        <div class="action-cell">
                                            <button type="button" class="btn btn-outline btn-sm btn-view-survey"
                                                data-survey="<?= e(json_encode($row, $jsonFlags)) ?>">Ver</button>
                                            <button type="button" class="btn btn-outline btn-sm btn-edit-survey"
                                                data-survey="<?= e(json_encode($row, $jsonFlags)) ?>">Editar</button>
                                            <form method="post" action="dashboard.php?tab=surveys" style="margin: 0;"
                                                  onsubmit="return confirm('¿Seguro que deseas eliminar la encuesta #<?= (int)$row['id'] ?>?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_survey">
                                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="glass-section dash-panel <?= $activeTab !== 'scores' ? 'oculto' : '' ?>" id="tab-scores">
            <span class="section-kicker">Minijuego Secreto</span>
            <h2>Ranking de Plataformas 67</h2>
            <p>Edita apodos o elimina puntuaciones guardadas en <code>puntuaciones_juego</code>.</p>

            <div class="tabla-scroll">
                <table class="datos" style="min-width: 650px;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Jugador</th>
                            <th>Puntuación</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($puntuaciones)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 28px;">
                                    Aún no hay puntuaciones guardadas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($puntuaciones as $sc): ?>
                                <tr>
                                    <td>#<?= (int)$sc['id'] ?></td>
                                    <td><strong><?= e($sc['nombre']) ?></strong></td>
                                    <td style="color: var(--turquesa); font-weight: 800;"><?= number_format((int)$sc['puntuacion']) ?></td>
                                    <td><?= e((string)($sc['fecha_fmt'] ?? '')) ?></td>
                                    <td>
                                        <div class="action-cell">
                                            <button type="button" class="btn btn-outline btn-sm btn-edit-score"
                                                data-score="<?= e(json_encode($sc, $jsonFlags)) ?>">Editar</button>
                                            <form method="post" action="dashboard.php?tab=scores" style="margin: 0;"
                                                  onsubmit="return confirm('¿Eliminar la puntuación de <?= e($sc['nombre']) ?>?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_score">
                                                <input type="hidden" name="id" value="<?= (int)$sc['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="glass-section dash-panel <?= $activeTab !== 'camarun' ? 'oculto' : '' ?>" id="tab-camarun">
            <span class="section-kicker">Easter Egg Retro</span>
            <h2>Ranking de CamaRUN 🦐</h2>
            <p>Registros guardados desde el juego pixel-art en <code>puntuaciones_camarun</code>.</p>

            <div class="tabla-scroll">
                <table class="datos" style="min-width: 680px;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Jugador</th>
                            <th>Modo</th>
                            <th>Puntos</th>
                            <th>Premio / Rango</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($puntuacionesCamarun)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 28px;">
                                    Todavía no hay puntajes registrados en CamaRUN.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($puntuacionesCamarun as $cm): ?>
                                <tr>
                                    <td>#<?= (int)$cm['id'] ?></td>
                                    <td><strong><?= e($cm['nombre']) ?></strong></td>
                                    <td><?= e($cm['modo']) ?></td>
                                    <td style="color: var(--turquesa); font-weight: 800;"><?= number_format((int)$cm['puntuacion']) ?></td>
                                    <td><?= e($cm['rango']) ?></td>
                                    <td><?= e((string)($cm['fecha_fmt'] ?? '')) ?></td>
                                    <td>
                                        <form method="post" action="dashboard.php?tab=camarun" style="margin: 0;"
                                              onsubmit="return confirm('¿Eliminar el puntaje de <?= e($cm['nombre']) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_camarun">
                                            <input type="hidden" name="id" value="<?= (int)$cm['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="glass-section dash-panel <?= $activeTab !== 'account' ? 'oculto' : '' ?>" id="tab-account">
            <span class="section-kicker">Seguridad del Panel</span>
            <h2>Administradores y Contraseña</h2>

            <div class="pillars-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); margin-top: 18px;">
                <div class="pillar-card">
                    <h3>Cambiar mi contraseña</h3>
                    <p style="font-size: 0.85rem; margin-bottom: 16px;">Usuario actual: <strong><?= e($admin['nombre_completo']) ?></strong></p>
                    <form method="post" action="dashboard.php?tab=account">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="field-group">
                            <label for="current_password">Contraseña actual</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        <div class="field-group">
                            <label for="new_password">Nueva contraseña (mín. 8 caracteres)</label>
                            <input type="password" id="new_password" name="new_password" required minlength="8">
                        </div>
                        <div class="field-group">
                            <label for="confirm_password">Confirmar nueva contraseña</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
                        </div>
                        <button type="submit" class="btn btn-glow btn-sm">Actualizar contraseña</button>
                    </form>
                </div>

                <div class="pillar-card">
                    <h3>Agregar administrador</h3>
                    <p style="font-size: 0.85rem; margin-bottom: 16px;">Crea cuentas adicionales con acceso protegido por hash bcrypt.</p>
                    <form method="post" action="dashboard.php?tab=account">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create_admin">
                        <div class="field-group">
                            <label for="new_username">Nombre de usuario</label>
                            <input type="text" id="new_username" name="new_username" required maxlength="80" placeholder="ej. docente.tutor">
                        </div>
                        <div class="field-group">
                            <label for="new_fullname">Nombre completo</label>
                            <input type="text" id="new_fullname" name="new_fullname" required maxlength="120" placeholder="Nombre completo">
                        </div>
                        <div class="field-group">
                            <label for="new_admin_password">Contraseña (mín. 8 caracteres)</label>
                            <input type="password" id="new_admin_password" name="new_admin_password" required minlength="8">
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm">Crear administrador</button>
                    </form>
                </div>
            </div>

            <h3 style="margin-top: 26px;">Administradores registrados</h3>
            <div class="tabla-scroll" style="margin-top: 10px;">
                <table class="datos" style="min-width: 520px;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Nombre Completo</th>
                            <th>Rol</th>
                            <th>Último Acceso</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($adminsList as $adm): ?>
                            <tr>
                                <td>#<?= (int)$adm['id'] ?></td>
                                <td><?= e($adm['username']) ?></td>
                                <td><strong><?= e($adm['nombre_completo']) ?></strong></td>
                                <td><span class="source-badge xlsx"><?= e($adm['rol']) ?></span></td>
                                <td><?= e((string)($adm['ultimo_fmt'] ?? 'Primer acceso')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <div class="modal-backdrop" id="viewSurveyModal" role="dialog" aria-modal="true" aria-labelledby="viewModalTitle">
        <div class="modal-box">
            <div class="modal-head">
                <h3 id="viewModalTitle" style="margin: 0;">Detalle de Encuesta</h3>
                <button type="button" class="modal-close" data-close-modal="viewSurveyModal">✕</button>
            </div>
            <div id="viewSurveyBody" class="detail-grid"></div>
        </div>
    </div>

    <div class="modal-backdrop" id="editSurveyModal" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
        <div class="modal-box">
            <div class="modal-head">
                <h3 id="editModalTitle" style="margin: 0;">Editar Encuesta</h3>
                <button type="button" class="modal-close" data-close-modal="editSurveyModal">✕</button>
            </div>
            <form method="post" action="dashboard.php?tab=surveys" id="editSurveyForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_survey">
                <input type="hidden" name="id" id="editSurveyId">

                <div class="field-group">
                    <label for="editNombreParticipante">Nombre del participante</label>
                    <input type="text" id="editNombreParticipante" name="nombre_participante" maxlength="100">
                </div>
                <div class="field-group">
                    <label for="editCorreoContacto">Correo electrónico (opcional)</label>
                    <input type="email" id="editCorreoContacto" name="correo_contacto" maxlength="120">
                </div>
                <div class="field-group">
                    <label for="editEdad">Edad (opcional)</label>
                    <input type="number" id="editEdad" name="edad" min="10" max="99">
                </div>

                <?php foreach ($schema as $campo => $meta): ?>
                    <div class="field-group">
                        <label><?= e($meta['label']) ?></label>
                        <?php if ($meta['type'] === 'checkbox'): ?>
                            <div class="checkbox-group">
                                <?php foreach ($meta['options'] as $optVal => $optLabel): ?>
                                    <label>
                                        <input type="checkbox" name="<?= e($campo) ?>[]" value="<?= e((string)$optVal) ?>" class="edit-cb-<?= e($campo) ?>">
                                        <?= e($optLabel) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <select name="<?= e($campo) ?>" id="edit_<?= e($campo) ?>" required>
                                <?php foreach ($meta['options'] as $optVal): ?>
                                    <option value="<?= e($optVal) ?>"><?= e($optVal) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="field-group">
                    <label for="editPropuesta">20. Propuesta</label>
                    <textarea id="editPropuesta" name="propuesta" rows="3" maxlength="500"></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal="editSurveyModal">Cancelar</button>
                    <button type="submit" class="btn btn-glow btn-sm">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-backdrop" id="editScoreModal" role="dialog" aria-modal="true" aria-labelledby="editScoreTitle">
        <div class="modal-box" style="max-width: 440px;">
            <div class="modal-head">
                <h3 id="editScoreTitle" style="margin: 0;">Editar Puntuación</h3>
                <button type="button" class="modal-close" data-close-modal="editScoreModal">✕</button>
            </div>
            <form method="post" action="dashboard.php?tab=scores">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_score">
                <input type="hidden" name="id" id="editScoreId">

                <div class="field-group">
                    <label for="editScoreNombre">Jugador</label>
                    <input type="text" id="editScoreNombre" name="nombre" maxlength="35" required>
                </div>
                <div class="field-group">
                    <label for="editScorePuntos">Puntuación</label>
                    <input type="number" id="editScorePuntos" name="puntuacion" min="0" max="99999999" required>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal="editScoreModal">Cancelar</button>
                    <button type="submit" class="btn btn-glow btn-sm">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <?php require __DIR__ . '/footer.php'; ?>
    <button type="button" class="back-to-top" id="backToTopBtn" aria-label="Volver arriba">↑</button>
    <script defer src="js/animaciones.js?v=5.0"></script>

    <script>
    (function() {
        const schema = <?= json_encode($schema, $jsonFlags) ?>;

        const tabBtns = document.querySelectorAll('.dash-tab-btn');
        const panels = document.querySelectorAll('.dash-panel');
        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-tab');
                tabBtns.forEach(b => b.classList.toggle('active', b === btn));
                panels.forEach(p => p.classList.toggle('oculto', p.id !== 'tab-' + target));
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach(btn => {
            btn.addEventListener('click', () => {
                const modal = document.getElementById(btn.getAttribute('data-close-modal'));
                if (modal) modal.classList.remove('is-open');
            });
        });

        document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
            backdrop.addEventListener('click', (e) => {
                if (e.target === backdrop) backdrop.classList.remove('is-open');
            });
        });

        function addDetailItem(container, label, value) {
            const div = document.createElement('div');
            div.className = 'detail-item';
            const sm = document.createElement('small');
            sm.textContent = label;
            const sp = document.createElement('span');
            sp.textContent = value || '—';
            div.appendChild(sm);
            div.appendChild(sp);
            container.appendChild(div);
        }

        document.querySelectorAll('.btn-view-survey').forEach(btn => {
            btn.addEventListener('click', () => {
                const row = JSON.parse(btn.getAttribute('data-survey') || '{}');
                const body = document.getElementById('viewSurveyBody');
                const title = document.getElementById('viewModalTitle');
                if (!body) return;
                body.innerHTML = '';
                if (title) title.textContent = `Encuesta #${row.id || ''}`;

                addDetailItem(body, 'Participante', row.nombre_participante || 'Anónimo');
                addDetailItem(body, 'Correo', row.correo_contacto || 'No proporcionado');
                addDetailItem(body, 'Edad', row.edad ? String(row.edad) : 'No proporcionada');
                addDetailItem(body, 'Fecha de registro', row.fecha_registro || '—');
                Object.keys(schema).forEach(key => {
                    addDetailItem(body, schema[key].label, row[key] || '—');
                });
                addDetailItem(body, '20. Propuesta', row.propuesta || 'Sin propuesta');

                document.getElementById('viewSurveyModal').classList.add('is-open');
            });
        });

        document.querySelectorAll('.btn-edit-survey').forEach(btn => {
            btn.addEventListener('click', () => {
                const row = JSON.parse(btn.getAttribute('data-survey') || '{}');
                document.getElementById('editModalTitle').textContent = `Editar Encuesta #${row.id || ''}`;
                document.getElementById('editSurveyId').value = row.id || '';
                document.getElementById('editNombreParticipante').value = row.nombre_participante || '';
                document.getElementById('editCorreoContacto').value = row.correo_contacto || '';
                document.getElementById('editEdad').value = row.edad || '';
                document.getElementById('editPropuesta').value = row.propuesta || '';

                Object.keys(schema).forEach(key => {
                    if (schema[key].type === 'checkbox') {
                        const selected = String(row[key] || '').split(',').map(s => s.trim().toLowerCase());
                        document.querySelectorAll(`.edit-cb-${key}`).forEach(cb => {
                            cb.checked = selected.includes(cb.value.toLowerCase());
                        });
                    } else {
                        const sel = document.getElementById('edit_' + key);
                        if (sel) {
                            const val = row[key] || '';
                            if (Array.from(sel.options).some(o => o.value === val)) sel.value = val;
                        }
                    }
                });

                document.getElementById('editSurveyModal').classList.add('is-open');
            });
        });

        document.querySelectorAll('.btn-edit-score').forEach(btn => {
            btn.addEventListener('click', () => {
                const sc = JSON.parse(btn.getAttribute('data-score') || '{}');
                document.getElementById('editScoreId').value = sc.id || '';
                document.getElementById('editScoreNombre').value = sc.nombre || '';
                document.getElementById('editScorePuntos').value = sc.puntuacion || 0;
                document.getElementById('editScoreModal').classList.add('is-open');
            });
        });
    })();
    </script>
</body>
</html>

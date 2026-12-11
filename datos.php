<?php
// Pagina publica de resultados y graficas de la encuesta
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/survey_config.php';

function leerDB(?PDO $pdo): array {
    if (!$pdo) return [];
    $datos = [];
    try {
        $stmt = $pdo->query("SELECT
            sabe_bullying, escuchado_bullying, es_problema,
            tipos_bullying, frecuencia, apodos_bullying,
            afecta_rendimiento, causa_emocionales, ha_presenciado,
            sabe_que_hacer, a_quien_acudir, maestros_actuan,
            victimas_apoyo, redes_aumentan, visto_ciberbullying,
            orientacion_psicologica, sanciones_ayudan, mas_campanas,
            participaria, propuesta
        FROM encuesta_bullying ORDER BY id ASC");

        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                array_unshift($row, '(BD)');
                $datos[] = $row;
            }
        }
    } catch (Throwable $e) {
        error_log('Error al leer encuestas en datos.php: ' . $e->getMessage());
    }
    return $datos;
}

$xlsx = read_xlsx_survey(__DIR__);
$encabezados = $xlsx['headers'];
$datosXlsx = $xlsx['rows'];
$datosDB = leerDB($pdo);

$datos = array_merge($datosXlsx, $datosDB);
$totalRespuestas = count($datos);
$totalXlsx = count($datosXlsx);
$totalDB = count($datosDB);

function contarRespuestas(array $datos, int $col): array {
    $conteo = [];
    foreach ($datos as $fila) {
        $valor = normalize_survey_answer((string)($fila[$col] ?? ''));
        if ($valor === '') continue;
        $conteo[$valor] = ($conteo[$valor] ?? 0) + 1;
    }
    arsort($conteo);
    return $conteo;
}

function contarTiposBullying(array $datos, int $col): array {
    $tipos = [
        'Físico' => 0,
        'Verbal' => 0,
        'Psicológico' => 0,
        'Ciberbullying' => 0,
    ];
    foreach ($datos as $fila) {
        $valor = (string)($fila[$col] ?? '');
        if (stripos($valor, 'Fisico') !== false || stripos($valor, 'Físico') !== false) $tipos['Físico']++;
        if (stripos($valor, 'Verbal') !== false) $tipos['Verbal']++;
        if (stripos($valor, 'Psicologico') !== false || stripos($valor, 'Psicológico') !== false) $tipos['Psicológico']++;
        if (stripos($valor, 'Ciberbullying') !== false || stripos($valor, 'Cyberbullying') !== false) $tipos['Ciberbullying']++;
    }
    arsort($tipos);
    return $tipos;
}

$preguntasBullying = [
    1  => 'bar',
    3  => 'pie',
    4  => 'bar',
    5  => 'bar',
    6  => 'pie',
    9  => 'pie',
    10 => 'pie',
    11 => 'bar',
    14 => 'pie',
    18 => 'pie',
];

$colores = [
    'rgba(52, 84, 209, 0.85)',
    'rgba(52, 209, 191, 0.85)',
    'rgba(139, 92, 246, 0.82)',
    'rgba(96, 165, 250, 0.82)',
    'rgba(251, 191, 36, 0.8)',
    'rgba(251, 113, 133, 0.8)',
    'rgba(45, 212, 191, 0.75)',
    'rgba(148, 163, 184, 0.7)',
];

$coloresBorde = [
    'rgba(52, 84, 209, 1)',
    'rgba(52, 209, 191, 1)',
    'rgba(139, 92, 246, 1)',
    'rgba(96, 165, 250, 1)',
    'rgba(251, 191, 36, 1)',
    'rgba(251, 113, 133, 1)',
    'rgba(45, 212, 191, 1)',
    'rgba(148, 163, 184, 1)',
];

$sabenQue = contarRespuestas($datos, 1);
$porcSi = ($totalRespuestas > 0 && isset($sabenQue['Sí']))
    ? round(($sabenQue['Sí'] / $totalRespuestas) * 100)
    : 0;

$esProblema = contarRespuestas($datos, 3);
$porcProblema = ($totalRespuestas > 0 && isset($esProblema['Sí']))
    ? round(($esProblema['Sí'] / $totalRespuestas) * 100)
    : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Estadísticas y gráficas actualizadas sobre la percepción del bullying escolar.">
    <title>Resultados de la Encuesta · ConviveSeguro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=5.0">
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body>
    <div class="scroll-progress-bar" id="scrollProgressBar" aria-hidden="true"></div>

    <?php require __DIR__ . '/navbar.php'; ?>

    <div class="page-header">
        <span class="hero-badge">Análisis Estadístico</span>
        <h1>Resultados de la Encuesta</h1>
        <p>Visualización unificada de respuestas históricas (XLSX) y participaciones recientes registradas en la base de datos.</p>
    </div>

    <main>
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px;">
            <a href="index.php" class="btn-volver" style="margin-bottom: 0;">← Volver al inicio</a>
            <a href="contacto.php" class="btn btn-glow btn-sm">Participar en la encuesta +</a>
        </div>

        <div class="page-visual-strip reveal-on-scroll">
            <img src="img/comunidad-segura.webp" alt="Análisis grupal de resultados sobre convivencia escolar" loading="lazy" width="960" height="540">
            <div>
                <span class="section-kicker">Transparencia escolar</span>
                <h3>Resultados en tiempo real</h3>
                <p>Estas gráficas combinan la encuesta base en Excel con las nuevas participaciones enviadas desde esta página y guardadas en MySQL.</p>
            </div>
        </div>

        <div class="stats-banner">
            <div class="stat-card">
                <span class="num"><?= $totalRespuestas ?></span>
                <span class="label">Respuestas totales</span>
            </div>
            <div class="stat-card">
                <span class="num"><?= $totalXlsx ?></span>
                <span class="label">Encuesta base <span class="source-badge xlsx">XLSX</span></span>
            </div>
            <div class="stat-card">
                <span class="num"><?= $totalDB ?></span>
                <span class="label">Encuesta web <span class="source-badge db">BD</span></span>
            </div>
            <div class="stat-card">
                <span class="num"><?= $porcSi ?>%</span>
                <span class="label">Saben qué es el bullying</span>
            </div>
            <div class="stat-card">
                <span class="num"><?= $porcProblema ?>%</span>
                <span class="label">Lo perciben como problema</span>
            </div>
        </div>

        <section class="glass-section">
            <span class="section-kicker">Indicadores clave</span>
            <h2>Gráficas de Resultados</h2>
            <p>Las etiquetas equivalentes se agrupan automáticamente para ofrecer una lectura clara de la comunidad escolar.</p>

            <div class="charts-grid">
                <?php
                $chartId = 0;
                foreach ($preguntasBullying as $col => $tipoGrafica):
                    $chartId++;
                    $pregunta = $encabezados[$col] ?? "Pregunta {$col}";
                ?>
                <div class="chart-card">
                    <h3><?= e($pregunta) ?></h3>
                    <div class="chart-container">
                        <canvas id="chart<?= $chartId ?>"></canvas>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="glass-section">
            <span class="section-kicker">Detalle anónimo</span>
            <h2>Tabla de Respuestas</h2>
            <p>Consulta el desglose completo de las 19 preguntas cerradas por cada participante.</p>
            <button type="button" class="toggle-btn" id="toggleTableBtn">Mostrar / Ocultar tabla de respuestas</button>

            <div id="tabla-container" class="oculto">
                <p class="table-scroll-hint">Desliza horizontalmente para ver todas las columnas →</p>
                <div class="tabla-scroll">
                    <table class="datos">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Fuente</th>
                                <?php for ($i = 1; $i < count($encabezados) - 1; $i++): ?>
                                    <th><?= e($encabezados[$i]) ?></th>
                                <?php endfor; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($datos as $idx => $fila): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td>
                                    <?php if ($idx < $totalXlsx): ?>
                                        <span class="source-badge xlsx">XLSX</span>
                                    <?php else: ?>
                                        <span class="source-badge db">BD</span>
                                    <?php endif; ?>
                                </td>
                                <?php for ($i = 1; $i < count($encabezados) - 1; $i++): ?>
                                    <td><?= e(normalize_survey_answer((string)($fila[$i] ?? ''))) ?></td>
                                <?php endfor; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <?php require __DIR__ . '/footer.php'; ?>
    <button type="button" class="back-to-top" id="backToTopBtn" aria-label="Volver arriba">↑</button>
    <script defer src="js/animaciones.js?v=5.0"></script>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggleBtn = document.getElementById('toggleTableBtn');
        const tablaContainer = document.getElementById('tabla-container');
        if (toggleBtn && tablaContainer) {
            toggleBtn.addEventListener('click', () => tablaContainer.classList.toggle('oculto'));
        }

        if (typeof Chart === 'undefined') return;

        Chart.defaults.color = 'rgba(241, 245, 249, 0.72)';
        Chart.defaults.borderColor = 'rgba(241, 245, 249, 0.08)';
        Chart.defaults.font.family = "'Inter', sans-serif";

        <?php
        $jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE;
        $chartId = 0;
        foreach ($preguntasBullying as $col => $tipoGrafica):
            $chartId++;
            $conteo = ($col === 4) ? contarTiposBullying($datos, $col) : contarRespuestas($datos, $col);
            $labels = array_keys($conteo);
            $valores = array_values($conteo);
            $bgColors = [];
            $bdColors = [];
            for ($k = 0; $k < count($labels); $k++) {
                $bgColors[] = $colores[$k % count($colores)];
                $bdColors[] = $coloresBorde[$k % count($coloresBorde)];
            }
        ?>
        new Chart(document.getElementById('chart<?= $chartId ?>'), {
            type: <?= json_encode($tipoGrafica === 'pie' ? 'doughnut' : 'bar', $jsonFlags) ?>,
            data: {
                labels: <?= json_encode($labels, $jsonFlags) ?>,
                datasets: [{
                    label: 'Respuestas',
                    data: <?= json_encode($valores, $jsonFlags) ?>,
                    backgroundColor: <?= json_encode($bgColors, $jsonFlags) ?>,
                    borderColor: <?= json_encode($bdColors, $jsonFlags) ?>,
                    borderWidth: 2,
                    borderRadius: <?= $tipoGrafica === 'bar' ? '8' : '0' ?>
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: <?= $tipoGrafica === 'pie' ? 'true' : 'false' ?>,
                        position: 'bottom',
                        labels: { font: { size: 11 }, padding: 14, color: 'rgba(241, 245, 249, 0.8)' }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(12, 16, 30, 0.95)',
                        titleColor: '#34d1bf',
                        bodyColor: '#f1f5f9',
                        borderColor: 'rgba(52, 209, 191, 0.35)',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? ((context.raw / total) * 100).toFixed(1) : '0.0';
                                return `${context.label}: ${context.raw} (${pct}%)`;
                            }
                        }
                    }
                }
                <?php if ($tipoGrafica === 'bar'): ?>,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 11 }, color: 'rgba(241, 245, 249, 0.55)' },
                        grid: { color: 'rgba(241, 245, 249, 0.05)' }
                    },
                    x: {
                        ticks: { font: { size: 11 }, color: 'rgba(241, 245, 249, 0.65)' },
                        grid: { display: false }
                    }
                }
                <?php endif; ?>
            }
        });
        <?php endforeach; ?>
    });
    </script>
</body>
</html>

<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/survey_config.php';

$schema = get_survey_schema();
$confirmacion = '';
$tipoAlerta = '';
$formValues = $_POST ?? [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrfPost = filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW);
    if (!verify_csrf(is_string($csrfPost) ? $csrfPost : '')) {
        $confirmacion = 'Tu sesión de formulario expiró o la solicitud no es válida. Recarga la página e inténtalo de nuevo.';
        $tipoAlerta = 'error';
    } else {
        $resultado = validate_and_sanitize_survey_post($_POST);
        if (!$resultado['ok']) {
            $confirmacion = $resultado['error'];
            $tipoAlerta = 'error';
        } elseif (!$pdo) {
            $confirmacion = 'No hay conexión con la base de datos en este momento. Inténtalo más tarde.';
            $tipoAlerta = 'error';
        } else {
            $v = $resultado['data'];
            try {
                $sql = "INSERT INTO encuesta_bullying (
                    nombre_participante, correo_contacto, edad, sexo,
                    sabe_bullying, escuchado_bullying, es_problema,
                    tipos_bullying, frecuencia, apodos_bullying,
                    afecta_rendimiento, causa_emocionales, ha_presenciado,
                    sabe_que_hacer, a_quien_acudir, maestros_actuan,
                    victimas_apoyo, redes_aumentan, visto_ciberbullying,
                    orientacion_psicologica, sanciones_ayudan, mas_campanas,
                    participaria, propuesta
                ) VALUES (
                    :nombre_participante, :correo_contacto, :edad, :sexo,
                    :sabe_bullying, :escuchado_bullying, :es_problema,
                    :tipos_bullying, :frecuencia, :apodos_bullying,
                    :afecta_rendimiento, :causa_emocionales, :ha_presenciado,
                    :sabe_que_hacer, :a_quien_acudir, :maestros_actuan,
                    :victimas_apoyo, :redes_aumentan, :visto_ciberbullying,
                    :orientacion_psicologica, :sanciones_ayudan, :mas_campanas,
                    :participaria, :propuesta
                )";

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
                ]);

                $confirmacion = '¡Gracias por participar! Tu encuesta se guardó correctamente en la base de datos.';
                $tipoAlerta = 'success';
                $formValues = [];
            } catch (Throwable $e) {
                error_log('Error al guardar encuesta: ' . $e->getMessage());
                $confirmacion = 'Ocurrió un problema al guardar tus respuestas. Inténtalo de nuevo.';
                $tipoAlerta = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Participa en la encuesta anónima sobre bullying escolar de ConviveSeguro.">
    <title>Encuesta sobre Bullying · ConviveSeguro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=5.0">
</head>
<body>
    <div class="scroll-progress-bar" id="scrollProgressBar" aria-hidden="true"></div>

    <?php require __DIR__ . '/navbar.php'; ?>

    <div class="page-header">
        <span class="hero-badge">Participación Anónima</span>
        <h1>Encuesta sobre Bullying Escolar</h1>
        <p>Tus respuestas ayudan a identificar áreas de mejora en la convivencia escolar. Todos los datos son tratados de forma confidencial.</p>
    </div>

    <main>
        <a href="index.php" class="btn-volver">← Volver al inicio</a>

        <div class="page-visual-strip reveal-on-scroll">
            <img src="img/red-apoyo.webp" alt="Espacio de apoyo y orientación escolar" loading="lazy" width="960" height="540">
            <div>
                <span class="section-kicker">Espacio confidencial</span>
                <h3>Tu opinión cuenta para mejorar el plantel</h3>
                <p>No necesitas poner tu nombre ni tu correo si prefieres mantenerte anónimo. Tus respuestas se guardan de forma segura y ayudan a detectar qué problemas atender primero.</p>
            </div>
        </div>

        <?php if ($confirmacion !== ''): ?>
            <div class="alert alert-<?= e($tipoAlerta) ?>" role="alert">
                <?= e($confirmacion) ?>
                <?php if ($tipoAlerta === 'success'): ?>
                    <div style="margin-top: 10px;">
                        <a href="datos.php" class="btn btn-outline btn-sm">Ver resultados actualizados →</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <section class="glass-section">
            <span class="section-kicker">Cuestionario estudiantil</span>
            <h2>Responde la encuesta</h2>
            <p>Las preguntas numeradas son obligatorias. Los datos de contacto y la propuesta final son opcionales.</p>

            <div class="survey-progress-bar-wrap">
                <div class="survey-progress-meta">
                    <span>Progreso del cuestionario</span>
                    <span id="surveyProgressText">0 / 20 completadas</span>
                </div>
                <div class="survey-progress-track">
                    <div class="survey-progress-fill" id="surveyProgressFill"></div>
                </div>
            </div>

            <form method="post" action="contacto.php" id="encuesta-form">
                <?= csrf_field() ?>

                <div class="form-row-grid">
                    <div class="form-question" style="margin-bottom: 0; border-bottom: none; padding-bottom: 0;">
                        <label class="question-label" for="nombre_participante">
                            Tu nombre <span class="optional-tag">(opcional)</span>
                        </label>
                        <input type="text" id="nombre_participante" name="nombre_participante" maxlength="100"
                            value="<?= e(is_string($formValues['nombre_participante'] ?? null) ? $formValues['nombre_participante'] : '') ?>"
                            placeholder="Puedes dejarlo vacío para responder anónimamente">
                    </div>

                    <div class="form-question" style="margin-bottom: 0; border-bottom: none; padding-bottom: 0;">
                        <label class="question-label" for="correo_contacto">
                            Correo electrónico <span class="optional-tag">(opcional)</span>
                        </label>
                        <input type="email" id="correo_contacto" name="correo_contacto" maxlength="120"
                            value="<?= e(is_string($formValues['correo_contacto'] ?? null) ? $formValues['correo_contacto'] : '') ?>"
                            placeholder="ejemplo@correo.com">
                    </div>

                    <div class="form-question" style="margin-bottom: 0; border-bottom: none; padding-bottom: 0;">
                        <label class="question-label" for="edad">
                            Edad <span class="optional-tag">(opcional)</span>
                        </label>
                        <input type="number" id="edad" name="edad" min="10" max="99" step="1"
                            value="<?= e(is_string($formValues['edad'] ?? null) ? $formValues['edad'] : '') ?>"
                            placeholder="Ej. 16">
                    </div>
                </div>

                <hr class="form-divider">

                <?php foreach ($schema as $campo => $meta): ?>
                    <div class="form-question" data-question-field="<?= e($campo) ?>" data-question-type="<?= e($meta['type']) ?>">
                        <label class="question-label">
                            <?= e($meta['label']) ?>
                            <?php if (!empty($meta['hint'])): ?>
                                <span class="optional-tag">(<?= e($meta['hint']) ?>)</span>
                            <?php endif; ?>
                        </label>

                        <?php if ($meta['type'] === 'checkbox'): ?>
                            <div class="checkbox-group">
                                <?php
                                $prevArr = is_array($formValues[$campo] ?? null) ? $formValues[$campo] : [];
                                foreach ($meta['options'] as $optVal => $optLabel):
                                    $checked = in_array((string)$optVal, $prevArr, true) ? 'checked' : '';
                                ?>
                                    <label>
                                        <input type="checkbox" name="<?= e($campo) ?>[]" value="<?= e((string)$optVal) ?>" <?= $checked ?>>
                                        <?= e($optLabel) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="radio-group">
                                <?php
                                $prevVal = is_string($formValues[$campo] ?? null) ? $formValues[$campo] : '';
                                foreach ($meta['options'] as $idx => $optVal):
                                    $checked = ($prevVal === $optVal) ? 'checked' : '';
                                ?>
                                    <label>
                                        <input type="radio" name="<?= e($campo) ?>" value="<?= e($optVal) ?>" <?= $idx === 0 ? 'required' : '' ?> <?= $checked ?>>
                                        <?= e($optVal) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="form-question">
                    <label class="question-label" for="propuesta">
                        20. ¿Qué propondrías para prevenir el bullying en tu escuela? <span class="optional-tag">(opcional)</span>
                    </label>
                    <textarea id="propuesta" name="propuesta" rows="4" maxlength="500"
                        placeholder="Escribe tu propuesta o sugerencia aquí (máximo 500 caracteres)..."><?= e(is_string($formValues['propuesta'] ?? null) ? $formValues['propuesta'] : '') ?></textarea>
                </div>

                <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                    <button type="submit" class="btn-primary btn-lg">Enviar encuesta segura ✓</button>
                    <span id="formValidationMsg" style="font-size: 0.85rem; color: #fda4af; display: none;"></span>
                </div>
            </form>
        </section>
    </main>

    <?php require __DIR__ . '/footer.php'; ?>
    <button type="button" class="back-to-top" id="backToTopBtn" aria-label="Volver arriba">↑</button>
    <script defer src="js/animaciones.js?v=5.0"></script>

    <script>
    (function() {
        const form = document.getElementById('encuesta-form');
        const progressText = document.getElementById('surveyProgressText');
        const progressFill = document.getElementById('surveyProgressFill');
        const validationMsg = document.getElementById('formValidationMsg');
        const questionBlocks = Array.from(document.querySelectorAll('.form-question[data-question-field]'));

        function updateProgress() {
            let done = 0;
            questionBlocks.forEach(block => {
                const inputs = block.querySelectorAll('input[type="radio"], input[type="checkbox"]');
                if (Array.from(inputs).some(i => i.checked)) done++;
            });
            const total = questionBlocks.length;
            const pct = total > 0 ? Math.round((done / total) * 100) : 0;
            if (progressText) progressText.textContent = `${done} / ${total} completadas`;
            if (progressFill) progressFill.style.width = `${pct}%`;
        }

        if (form) {
            form.addEventListener('change', () => {
                updateProgress();
                if (validationMsg) validationMsg.style.display = 'none';
            });

            form.addEventListener('submit', (e) => {
                // Valida que al menos un checkbox este marcado en preguntas de opcion multiple
                let firstMissing = null;
                questionBlocks.forEach(block => {
                    const inputs = block.querySelectorAll('input[type="radio"], input[type="checkbox"]');
                    if (!Array.from(inputs).some(i => i.checked) && !firstMissing) {
                        firstMissing = block;
                    }
                });

                if (firstMissing) {
                    e.preventDefault();
                    if (validationMsg) {
                        validationMsg.textContent = 'Por favor responde todas las preguntas obligatorias antes de enviar.';
                        validationMsg.style.display = 'inline';
                    }
                    firstMissing.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }

        updateProgress();
    })();
    </script>
</body>
</html>

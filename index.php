<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/survey_config.php';

// Metricas rapidas para la tarjeta principal (XLSX + MySQL)
$xlsx = read_xlsx_survey(__DIR__);
$totalXlsx = count($xlsx['rows']);
$totalWeb = 0;
$sabenSi = 0;
$totalConoc = 0;

foreach ($xlsx['rows'] as $row) {
    $v = normalize_survey_answer((string)($row[1] ?? ''));
    if ($v !== '') {
        $totalConoc++;
        if ($v === 'Sí') $sabenSi++;
    }
}

if ($pdo) {
    try {
        $statsRow = $pdo->query("SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN sabe_bullying IN ('Sí', 'Si', 'SI', 'si') THEN 1 ELSE 0 END) AS si_sabe,
            SUM(CASE WHEN sabe_bullying <> '' THEN 1 ELSE 0 END) AS con_resp
            FROM encuesta_bullying")->fetch(PDO::FETCH_ASSOC);

        if ($statsRow) {
            $totalWeb = (int)($statsRow['total'] ?? 0);
            $sabenSi += (int)($statsRow['si_sabe'] ?? 0);
            $totalConoc += (int)($statsRow['con_resp'] ?? 0);
        }
    } catch (Throwable $e) {
        error_log('Error cargando metricas en index.php: ' . $e->getMessage());
    }
}

$totalGlobal = $totalXlsx + $totalWeb;
$porcConocimiento = $totalConoc > 0 ? round(($sabenSi / $totalConoc) * 100) : 0;

// Tarjetas informativas para el carrusel de tipos de bullying
$tiposBullying = [
    [
        'num' => '01',
        'accent' => 'rose',
        'icon' => '🛑',
        'categoria' => 'Agresión directa',
        'titulo' => 'Bullying Físico',
        'descripcion' => 'Implica contacto corporal intencionado y reiterado con el propósito de causar dolor, someter o intimidar a un compañero dentro o fuera del plantel.',
        'ejemplos' => ['Empujones y zancadillas', 'Golpes o patadas', 'Encierros forzados', 'Bloqueo de paso'],
        'alerta' => 'Moretones sin explicación clara, ropa rota, pérdida frecuente de útiles o temor a transitar por pasillos y patios.',
    ],
    [
        'num' => '02',
        'accent' => 'amber',
        'icon' => '💬',
        'categoria' => 'Lenguaje hiriente',
        'titulo' => 'Bullying Verbal',
        'descripcion' => 'Consiste en utilizar la palabra de manera sistemática para ridiculizar, humillar o disminuir la autoestima de otra persona frente al grupo.',
        'ejemplos' => [
            'Apodos ofensivos',
            'Insultos reiterados',
            'Burlas sobre el físico',
            ['texto' => 'Llamarle camarón a una persona jorobada', 'easter_url' => 'camarun.php', 'easter_emoji' => '🦐'],
        ],
        'alerta' => 'Inseguridad al participar en clase, retraimiento progresivo, tristeza constante o rechazo repentino a asistir a clases.',
    ],
    [
        'num' => '03',
        'accent' => 'violet',
        'icon' => '🧠',
        'categoria' => 'Daño emocional',
        'titulo' => 'Bullying Psicológico',
        'descripcion' => 'Busca generar miedo, ansiedad crónica o dependencia emocional mediante conductas de intimidación y manipulación que afectan el bienestar mental.',
        'ejemplos' => ['Amenazas veladas', 'Chantaje o coacción', 'Miradas intimidatorias', 'Acoso silencioso'],
        'alerta' => 'Alteraciones del sueño o apetito, ansiedad constante, caída brusca del rendimiento académico y pérdida de confianza.',
    ],
    [
        'num' => '04',
        'accent' => 'cyan',
        'icon' => '📱',
        'categoria' => 'Entorno digital',
        'titulo' => 'Ciberbullying',
        'descripcion' => 'Hostigamiento continuo ejecutado mediante redes sociales, mensajería o videojuegos, lo que impide que la víctima descanse incluso estando en casa.',
        'ejemplos' => ['Difusión de fotos sin permiso', 'Memes humillantes', 'Suplantación de cuentas', 'Grupos de acoso'],
        'alerta' => 'Nerviosismo al recibir notificaciones, ocultamiento repentino del teléfono o cierre abrupto de sus perfiles digitales.',
    ],
    [
        'num' => '05',
        'accent' => 'teal',
        'icon' => '🤝',
        'categoria' => 'Exclusión relacional',
        'titulo' => 'Bullying Social',
        'descripcion' => 'Se enfoca en aislar a un estudiante de su red de compañeros, dañando su reputación y negándole pertenencia dentro de la vida escolar.',
        'ejemplos' => ['Ley del hielo', 'Rumores malintencionados', 'Excluir de equipos', 'Ridiculizar amistades'],
        'alerta' => 'Pasar los descansos en soledad, dificultad para integrarse en actividades grupales y sensación de rechazo permanente.',
    ],
    [
        'num' => '06',
        'accent' => 'blue',
        'icon' => '🎒',
        'categoria' => 'Daño patrimonial',
        'titulo' => 'Bullying Material',
        'descripcion' => 'Ocurre cuando se sustraen, esconden o destruyen deliberadamente las pertenencias de un estudiante para intimidarlo o provocarle conflictos.',
        'ejemplos' => ['Esconder mochilas o libros', 'Dañar dispositivos o útiles', 'Exigir dinero o comida', 'Arrojar pertenencias'],
        'alerta' => 'Desaparición constante de materiales escolares, solicitudes inusuales de dinero en casa y temor a llevar objetos propios.',
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ConviveSeguro: plataforma escolar informativa, encuesta anónima y análisis de resultados sobre prevención del bullying.">
    <title>ConviveSeguro · Prevención del Bullying Escolar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=5.0">
</head>
<body>
    <div class="scroll-progress-bar" id="scrollProgressBar" aria-hidden="true"></div>

    <?php require __DIR__ . '/navbar.php'; ?>

    <section class="hero-section">
        <div class="hero-bg-shapes" aria-hidden="true">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
        </div>
        <div class="hero-shell">
            <div>
                <span class="hero-badge">Programa de Convivencia Escolar · CBTis 49 · 5sF</span>
                <h1 class="hero-title">Construyamos aulas <span class="gradient-text">libres de bullying</span></h1>
                <p class="hero-subtitle">Informar, identificar a tiempo y actuar con empatía transforma nuestra comunidad educativa. Explora la guía informativa, participa en nuestra encuesta anónima y analiza los datos reales de tu entorno escolar.</p>
                <div class="hero-cta">
                    <a href="contacto.php" class="btn btn-glow btn-lg">Responder encuesta anónima →</a>
                    <a href="datos.php" class="btn btn-outline">Explorar estadísticas</a>
                </div>
                <div class="hero-trust-row">
                    <span><strong>✓</strong> 100% Confidencial</span>
                    <span><strong>✓</strong> 20 indicadores escolares</span>
                    <span><strong>✓</strong> Gráficas actualizadas</span>
                </div>
            </div>

            <aside class="hero-metrics-card" aria-label="Resumen de participación">
                <div class="hero-visual-banner">
                    <img src="img/hero-convivencia.webp" alt="Estudiantes apoyando a un compañero en el plantel escolar" width="960" height="540" fetchpriority="high">
                    <span class="visual-caption-pill">🤝 Comunidad segura · CBTis 49</span>
                </div>
                <div class="metrics-card-header">
                    <span class="metrics-card-title">Pulso Escolar en Vivo</span>
                    <span class="metrics-live-pill">XLSX + MySQL</span>
                </div>
                <div class="metrics-grid">
                    <div class="metric-box">
                        <span class="m-val"><?= (int)$totalGlobal ?></span>
                        <span class="m-lbl">Encuestas registradas en total</span>
                    </div>
                    <div class="metric-box">
                        <span class="m-val"><?= (int)$porcConocimiento ?>%</span>
                        <span class="m-lbl">Identifica qué es el bullying</span>
                    </div>
                    <div class="metric-box">
                        <span class="m-val">6</span>
                        <span class="m-lbl">Modalidades documentadas</span>
                    </div>
                    <div class="metric-box">
                        <span class="m-val"><?= (int)$totalWeb ?></span>
                        <span class="m-lbl">Registros desde la web</span>
                    </div>
                </div>
                <div class="metrics-card-note">
                    <span>Tu voz ayuda a detectar problemas reales y diseñar mejores campañas preventivas.</span>
                    <a href="datos.php">Ver más →</a>
                </div>
            </aside>
        </div>
    </section>

    <main>
        <section id="que-es" class="glass-section">
            <span class="section-kicker">Fundamentos</span>
            <h2>¿Qué es el bullying escolar?</h2>
            <p class="text-lead">El acoso escolar no es un conflicto pasajero ni una broma inocente: se trata de una <strong>conducta agresiva intencional y sostenida en el tiempo</strong> que vulnera la dignidad y seguridad de un estudiante.</p>

            <div class="pillars-grid">
                <article class="pillar-card">
                    <div class="pillar-icon" aria-hidden="true">🎯</div>
                    <h3>Intencionalidad</h3>
                    <p>Quien ejerce el acoso busca provocar daño físico, emocional o social de manera deliberada, no de forma accidental.</p>
                </article>
                <article class="pillar-card">
                    <div class="pillar-icon" aria-hidden="true">🔁</div>
                    <h3>Repetición continua</h3>
                    <p>No ocurre una sola vez; se mantiene mediante agresiones frecuentes que generan un clima constante de incertidumbre.</p>
                </article>
                <article class="pillar-card">
                    <div class="pillar-icon" aria-hidden="true">⚖️</div>
                    <h3>Desequilibrio de poder</h3>
                    <p>Existe una desventaja real o percibida —física, numérica, social o digital— que dificulta que la víctima se defienda sola.</p>
                </article>
            </div>
        </section>

        <section class="glass-section gallery-showcase">
            <span class="section-kicker">Cultura de paz</span>
            <h2>Espacios seguros dentro y fuera del aula</h2>
            <p class="text-lead">Prevenir el acoso empieza por reconocer cómo nos cuidamos tanto en la escuela como en redes sociales.</p>

            <div class="visual-cards-grid">
                <article class="visual-feature-card reveal-on-scroll">
                    <div class="vf-img-wrap">
                        <img src="img/ciberbullying.webp" alt="Escudo digital que protege frente al ciberbullying" loading="lazy" width="960" height="540">
                        <span class="vf-badge">Entorno Digital</span>
                    </div>
                    <div class="vf-body">
                        <h3>Cuida tu espacio en redes</h3>
                        <p>Bloquea agresores, guarda evidencia sin reenviarla y configura la privacidad de tus cuentas.</p>
                    </div>
                </article>

                <article class="visual-feature-card reveal-on-scroll">
                    <div class="vf-img-wrap">
                        <img src="img/red-apoyo.webp" alt="Estudiantes conversando con una orientadora escolar" loading="lazy" width="960" height="540">
                        <span class="vf-badge">Red de Apoyo</span>
                    </div>
                    <div class="vf-body">
                        <h3>Hablar a tiempo sí ayuda</h3>
                        <p>Acercarte a orientación escolar, un docente tutor o tu familia rompe el silencio y detiene el acoso.</p>
                    </div>
                </article>

                <article class="visual-feature-card reveal-on-scroll">
                    <div class="vf-img-wrap">
                        <img src="img/comunidad-segura.webp" alt="Estudiantes colaborando en campañas preventivas con estadísticas" loading="lazy" width="960" height="540">
                        <span class="vf-badge">Participación</span>
                    </div>
                    <div class="vf-body">
                        <h3>Datos reales, acciones reales</h3>
                        <p>Tu encuesta anónima nos ayuda a proponer campañas y talleres pensados para nuestra propia escuela.</p>
                    </div>
                </article>
            </div>
        </section>

        <section id="tipos" class="glass-section">
            <div class="section-header-row">
                <div>
                    <span class="section-kicker">Guía de reconocimiento</span>
                    <h2>Tipos de bullying y señales de alerta</h2>
                    <p style="margin-bottom: 0;">Desliza o navega por cada tarjeta para conocer cómo se manifiesta cada modalidad y cómo detectarla a tiempo.</p>
                </div>
                <div class="carousel-controls">
                    <span class="carousel-counter" id="carouselCounter">01 / 06</span>
                    <button type="button" class="carousel-btn" id="carouselPrev" aria-label="Tarjeta anterior">‹</button>
                    <button type="button" class="carousel-btn" id="carouselNext" aria-label="Siguiente tarjeta">›</button>
                </div>
            </div>

            <div class="types-carousel-wrapper" id="typesCarouselWrapper">
                <div class="types-carousel-viewport">
                    <div class="types-carousel-track" id="typesCarouselTrack" role="region" aria-label="Tarjetas informativas de tipos de bullying" tabindex="0">
                        <?php foreach ($tiposBullying as $tipo): ?>
                            <article class="type-carousel-card" data-accent="<?= e($tipo['accent']) ?>">
                                <div>
                                    <div class="tc-top">
                                        <span class="tc-step"><?= e($tipo['num']) ?> · <?= e($tipo['categoria']) ?></span>
                                        <div class="tc-icon-badge" aria-hidden="true"><?= $tipo['icon'] ?></div>
                                    </div>
                                    <h3 style="margin-top: 14px;"><?= e($tipo['titulo']) ?></h3>
                                    <p class="tc-desc"><?= e($tipo['descripcion']) ?></p>
                                </div>

                                <div class="tc-examples-box">
                                    <span class="tc-sublabel">Conductas frecuentes</span>
                                    <ul class="tc-tags">
                                        <?php foreach ($tipo['ejemplos'] as $ej): ?>
                                            <?php if (is_array($ej)): ?>
                                                <li>
                                                    <?= e($ej['texto']) ?>
                                                    <a href="<?= e($ej['easter_url']) ?>" class="easter-shrimp" title="🦐" aria-label="Secreto"><?= $ej['easter_emoji'] ?></a>
                                                </li>
                                            <?php else: ?>
                                                <li><?= e($ej) ?></li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>

                                <div class="tc-alert-box">
                                    <strong>Señal de alerta</strong>
                                    <?= e($tipo['alerta']) ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="carousel-footer-bar">
                    <div class="carousel-dots" id="carouselDots" aria-label="Indicadores de tarjetas">
                        <?php foreach ($tiposBullying as $idx => $tipo): ?>
                            <button type="button"
                                class="carousel-dot <?= $idx === 0 ? 'active' : '' ?>"
                                data-slide="<?= $idx ?>"
                                aria-label="Ir a <?= e($tipo['titulo']) ?>"></button>
                        <?php endforeach; ?>
                    </div>

                    <div class="carousel-progress-wrap">
                        <div class="carousel-progress-track" aria-hidden="true">
                            <div class="carousel-progress-fill" id="carouselProgressFill"></div>
                        </div>
                        <button type="button" class="carousel-autoplay-btn" id="carouselAutoplayBtn" aria-pressed="false">
                            ⏸ Pausar loop
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section id="que-hacer" class="glass-section">
            <span class="section-kicker">Protocolo de convivencia</span>
            <h2>¿Qué podemos hacer para detenerlo?</h2>
            <p class="text-lead">La prevención involucra a estudiantes, docentes y familias. Estas cuatro acciones marcan la diferencia ante cualquier situación de acoso:</p>

            <div class="action-grid">
                <div class="action-item">
                    <span class="action-num">01</span>
                    <div>
                        <strong>Rompe la complicidad</strong>
                        <p>No rías, no reenvíes capturas ni valides burlas. Sin audiencia que celebre la agresión, el acosador pierde fuerza.</p>
                    </div>
                </div>
                <div class="action-item">
                    <span class="action-num">02</span>
                    <div>
                        <strong>Acompaña a quien lo sufre</strong>
                        <p>Acércate, escucha sin juzgar e integra a tus compañeros en actividades y equipos escolares.</p>
                    </div>
                </div>
                <div class="action-item">
                    <span class="action-num">03</span>
                    <div>
                        <strong>Documenta con responsabilidad</strong>
                        <p>En casos de ciberbullying, guarda capturas de pantalla con fecha y usuario para presentarlas solo ante autoridades.</p>
                    </div>
                </div>
                <div class="action-item">
                    <span class="action-num">04</span>
                    <div>
                        <strong>Activa la red de apoyo</strong>
                        <p>Reporta oportunamente a tu tutor, departamento de orientación educativa, directivos o familia de confianza.</p>
                    </div>
                </div>
            </div>

            <div class="help-route-banner">
                <div>
                    <strong>¿Presencias o vives una situación de acoso?</strong>
                    <p>Acude de inmediato con orientación escolar o tu docente tutor. Pedir ayuda es un acto de valentía, nunca de debilidad.</p>
                </div>
                <a href="contacto.php" class="btn btn-outline">Compartir opinión anónima</a>
            </div>
        </section>

        <section class="glass-section quote-section">
            <blockquote>
                <span class="quote-mark">“</span>
                Ninguna diferencia justifica la violencia. Escuchar a tiempo, acompañar con respeto y alzar la voz <strong>puede transformar la vida de un compañero</strong>.
            </blockquote>
        </section>

        <section id="encuesta" class="glass-section cta-section">
            <span class="section-kicker">Participación estudiantil</span>
            <h2>Tu diagnóstico ayuda a mejorar nuestra escuela</h2>
            <p>Contesta nuestra encuesta anónima de 20 preguntas sobre convivencia y percepción del bullying. Los resultados alimentan las estadísticas públicas del proyecto.</p>
            <div class="cta-buttons">
                <a href="contacto.php" class="btn btn-glow btn-lg">Contestar encuesta ✨</a>
                <a href="datos.php" class="btn btn-outline">Ver resultados completos →</a>
            </div>
        </section>
    </main>

    <?php require __DIR__ . '/footer.php'; ?>
    <button type="button" class="back-to-top" id="backToTopBtn" aria-label="Volver arriba">↑</button>
    <script defer src="js/animaciones.js?v=5.0"></script>

    <script>
    (function() {
        // Marca en el menu la seccion visible al desplazarse
        const sections = document.querySelectorAll('section[id]');
        const navLinks = document.querySelectorAll('.nav-scroll-link');
        window.addEventListener('scroll', () => {
            let current = '';
            sections.forEach(s => {
                if (window.scrollY >= s.offsetTop - 140) current = s.getAttribute('id');
            });
            navLinks.forEach(a => {
                const href = a.getAttribute('href') || '';
                a.classList.toggle('active', current !== '' && href === '#' + current);
            });
        }, { passive: true });

        // Aparicion suave al entrar en pantalla
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(e => {
                if (e.isIntersecting) {
                    e.target.classList.add('revealed');
                    observer.unobserve(e.target);
                }
            });
        }, { threshold: 0.08 });

        document.querySelectorAll('section.glass-section, .pillar-card, .action-item').forEach(el => {
            el.classList.add('reveal-on-scroll');
            observer.observe(el);
        });

        // Carrusel infinito de tipos de bullying
        const wrapper = document.getElementById('typesCarouselWrapper');
        const track = document.getElementById('typesCarouselTrack');
        const prevBtn = document.getElementById('carouselPrev');
        const nextBtn = document.getElementById('carouselNext');
        const dots = Array.from(document.querySelectorAll('#carouselDots .carousel-dot'));
        const counter = document.getElementById('carouselCounter');
        const progressFill = document.getElementById('carouselProgressFill');
        const autoplayBtn = document.getElementById('carouselAutoplayBtn');

        if (!track) return;

        const origCards = Array.from(track.querySelectorAll('.type-carousel-card'));
        const totalReal = origCards.length;
        const cloneCount = Math.min(3, totalReal);

        const prependFrag = document.createDocumentFragment();
        const appendFrag = document.createDocumentFragment();
        for (let i = totalReal - cloneCount; i < totalReal; i++) {
            const cl = origCards[i].cloneNode(true);
            cl.setAttribute('aria-hidden', 'true');
            cl.dataset.clone = 'true';
            prependFrag.appendChild(cl);
        }
        for (let i = 0; i < cloneCount; i++) {
            const cl = origCards[i].cloneNode(true);
            cl.setAttribute('aria-hidden', 'true');
            cl.dataset.clone = 'true';
            appendFrag.appendChild(cl);
        }
        track.insertBefore(prependFrag, track.firstChild);
        track.appendChild(appendFrag);

        const allCards = Array.from(track.querySelectorAll('.type-carousel-card'));
        let currentIndex = cloneCount;
        let isAnimating = false;
        let autoplayEnabled = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let isHoverPaused = false;
        let elapsedMs = 0;
        const AUTOPLAY_DURATION = 4800;
        let lastTick = performance.now();

        function getGap() {
            const style = window.getComputedStyle(track);
            return parseFloat(style.columnGap || style.gap || '20') || 20;
        }

        function getStepWidth() {
            if (!allCards.length) return 365;
            return allCards[0].getBoundingClientRect().width + getGap();
        }

        function getRealIndex(idx) {
            return ((idx - cloneCount) % totalReal + totalReal) % totalReal;
        }

        function updateUI() {
            const realIdx = getRealIndex(currentIndex);
            allCards.forEach((card, i) => card.classList.toggle('is-active', i === currentIndex));
            dots.forEach((dot, i) => dot.classList.toggle('active', i === realIdx));
            if (counter) {
                counter.textContent = String(realIdx + 1).padStart(2, '0') + ' / ' + String(totalReal).padStart(2, '0');
            }
        }

        function setTrackTransform(animate, extraOffsetPx = 0) {
            track.classList.toggle('no-transition', !animate);
            const offset = -(currentIndex * getStepWidth()) + extraOffsetPx;
            track.style.transform = `translate3d(${offset}px, 0, 0)`;
            if (!animate) {
                void track.offsetWidth;
                track.classList.remove('no-transition');
            }
        }

        function normalizeLoopBoundary() {
            if (currentIndex >= cloneCount + totalReal) {
                currentIndex -= totalReal;
                setTrackTransform(false);
                updateUI();
            } else if (currentIndex < cloneCount) {
                currentIndex += totalReal;
                setTrackTransform(false);
                updateUI();
            }
            isAnimating = false;
        }

        function goToIndex(newIndex) {
            if (isAnimating) normalizeLoopBoundary();
            const maxIdx = allCards.length - cloneCount;
            currentIndex = Math.max(0, Math.min(maxIdx, newIndex));
            isAnimating = true;
            elapsedMs = 0;
            setTrackTransform(true);
            updateUI();
        }

        track.addEventListener('transitionend', (e) => {
            if (e.target === track && e.propertyName === 'transform') normalizeLoopBoundary();
        });

        if (prevBtn) prevBtn.addEventListener('click', () => goToIndex(currentIndex - 1));
        if (nextBtn) nextBtn.addEventListener('click', () => goToIndex(currentIndex + 1));

        dots.forEach(dot => {
            dot.addEventListener('click', () => {
                const targetReal = parseInt(dot.getAttribute('data-slide') || '0', 10);
                goToIndex(cloneCount + targetReal);
            });
        });

        track.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') { e.preventDefault(); goToIndex(currentIndex - 1); }
            if (e.key === 'ArrowRight') { e.preventDefault(); goToIndex(currentIndex + 1); }
        });

        // Arrastre tactil y con mouse
        let startX = 0, startY = 0, dragDx = 0, isPointerDown = false, dragMode = null;

        function onDragStart(x, y, target) {
            if (target && target.closest('a')) return; // permite hacer clic en enlaces del carrusel
            if (isAnimating) normalizeLoopBoundary();
            startX = x;
            startY = y;
            dragDx = 0;
            isPointerDown = true;
            dragMode = null;
            isHoverPaused = true;
        }

        function onDragMove(x, y, preventDefaultFn) {
            if (!isPointerDown) return;
            const dx = x - startX;
            const dy = y - startY;
            if (dragMode === null && (Math.abs(dx) > 6 || Math.abs(dy) > 6)) {
                dragMode = Math.abs(dx) >= Math.abs(dy) ? 'x' : 'y';
                if (dragMode === 'x') track.classList.add('is-dragging');
            }
            if (dragMode === 'x') {
                if (preventDefaultFn) preventDefaultFn();
                dragDx = dx;
                setTrackTransform(false, dragDx);
            }
        }

        function onDragEnd() {
            if (!isPointerDown) return;
            isPointerDown = false;
            track.classList.remove('is-dragging');
            isHoverPaused = false;

            if (dragMode === 'x') {
                const threshold = Math.min(70, getStepWidth() * 0.22);
                if (dragDx < -threshold) goToIndex(currentIndex + 1);
                else if (dragDx > threshold) goToIndex(currentIndex - 1);
                else setTrackTransform(true);
            }
            dragMode = null;
            dragDx = 0;
        }

        track.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) onDragStart(e.touches[0].clientX, e.touches[0].clientY, e.target);
        }, { passive: true });
        track.addEventListener('touchmove', (e) => {
            if (e.touches.length === 1) onDragMove(e.touches[0].clientX, e.touches[0].clientY, () => {
                if (e.cancelable) e.preventDefault();
            });
        }, { passive: false });
        track.addEventListener('touchend', onDragEnd);
        track.addEventListener('touchcancel', onDragEnd);

        track.addEventListener('mousedown', (e) => {
            if (e.button === 0) onDragStart(e.clientX, e.clientY, e.target);
        });
        window.addEventListener('mousemove', (e) => {
            if (isPointerDown) onDragMove(e.clientX, e.clientY, null);
        });
        window.addEventListener('mouseup', () => {
            if (isPointerDown) onDragEnd();
        });

        function updateAutoplayButton() {
            if (!autoplayBtn) return;
            autoplayBtn.textContent = autoplayEnabled ? '⏸ Pausar loop' : '▶ Reanudar loop';
            autoplayBtn.setAttribute('aria-pressed', autoplayEnabled ? 'false' : 'true');
        }

        if (autoplayBtn) {
            updateAutoplayButton();
            autoplayBtn.addEventListener('click', () => {
                autoplayEnabled = !autoplayEnabled;
                elapsedMs = 0;
                if (!autoplayEnabled && progressFill) progressFill.style.width = '0%';
                updateAutoplayButton();
            });
        }

        if (wrapper) {
            wrapper.addEventListener('mouseenter', () => { isHoverPaused = true; });
            wrapper.addEventListener('mouseleave', () => { isHoverPaused = false; });
            wrapper.addEventListener('focusin', () => { isHoverPaused = true; });
            wrapper.addEventListener('focusout', () => { isHoverPaused = false; });
        }

        function tickAutoplay(now) {
            const dt = Math.min(100, now - lastTick);
            lastTick = now;
            if (autoplayEnabled && !isHoverPaused && !document.hidden && !isPointerDown) {
                elapsedMs += dt;
                if (progressFill) {
                    progressFill.style.width = Math.min(100, (elapsedMs / AUTOPLAY_DURATION) * 100) + '%';
                }
                if (elapsedMs >= AUTOPLAY_DURATION) {
                    elapsedMs = 0;
                    goToIndex(currentIndex + 1);
                }
            }
            requestAnimationFrame(tickAutoplay);
        }

        window.addEventListener('resize', () => setTrackTransform(false));
        window.addEventListener('orientationchange', () => setTimeout(() => setTrackTransform(false), 120));

        setTrackTransform(false);
        updateUI();
        requestAnimationFrame(tickAutoplay);
    })();
    </script>
</body>
</html>

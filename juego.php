<?php
require_once __DIR__ . '/db.php';

$action = filter_input(INPUT_GET, 'action', FILTER_UNSAFE_RAW);

// Endpoint JSON para guardar puntajes del minijuego de plataformas
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $action === 'save_score') {
    header('Content-Type: application/json; charset=utf-8');

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'msg' => 'Formato de solicitud no válido.']);
        exit;
    }

    $token = is_string($data['csrf_token'] ?? null) ? $data['csrf_token'] : ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf($token)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'msg' => 'Sesión expirada. Recarga la página e inténtalo de nuevo.']);
        exit;
    }

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['status' => 'error', 'msg' => 'Base de datos no disponible temporalmente.']);
        exit;
    }

    $nombre = sanitize_text(is_string($data['nombre'] ?? null) ? $data['nombre'] : '', 35, false);
    if ($nombre === '') $nombre = 'Anónimo';
    if (preg_match('/^[\p{L}\p{N}\s._\-]+$/u', $nombre) !== 1) {
        $nombre = 'Jugador';
    }

    $puntuacion = sanitize_int($data['puntuacion'] ?? 0, 0, 99999999);

    try {
        $stmt = $pdo->prepare("INSERT INTO puntuaciones_juego (nombre, puntuacion) VALUES (:nombre, :puntuacion)");
        $stmt->execute([
            ':nombre' => $nombre,
            ':puntuacion' => $puntuacion,
        ]);
        echo json_encode(['status' => 'ok', 'nombre' => $nombre, 'puntuacion' => $puntuacion]);
    } catch (Throwable $e) {
        error_log('Error al guardar puntaje en juego.php: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'No se pudo guardar tu récord.']);
    }
    exit;
}

if ($action === 'get_scores') {
    header('Content-Type: application/json; charset=utf-8');
    $scores = [];
    if ($pdo) {
        try {
            $stmt = $pdo->query("SELECT nombre, puntuacion, DATE_FORMAT(fecha, '%d/%m %H:%i') AS fecha_fmt FROM puntuaciones_juego ORDER BY puntuacion DESC, id ASC LIMIT 10");
            $scores = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            error_log('Error al consultar ranking en juego.php: ' . $e->getMessage());
        }
    }
    echo json_encode($scores, JSON_UNESCAPED_UNICODE);
    exit;
}

$gameCsrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="description" content="Minijuego secreto de plataformas 67 en ConviveSeguro.">
    <title>Modo Secreto · Plataformas 67</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #070a14;
            --cyan: #34d1bf;
            --blue: #3454d1;
            --purple: #8b5cf6;
            --gold: #fbbf24;
            --red: #fb7185;
            --text: #f1f5f9;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; user-select: none; -webkit-user-select: none; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at top, #131c3d 0%, var(--bg) 65%);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px;
            overflow-x: hidden;
        }

        .game-topbar {
            width: 100%;
            max-width: 960px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        .back-link {
            color: var(--cyan);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(52, 209, 191, 0.1);
            border: 1px solid rgba(52, 209, 191, 0.25);
        }
        .back-link:hover { background: rgba(52, 209, 191, 0.2); }

        .game-title-pill {
            font-weight: 800;
            font-size: 0.95rem;
            letter-spacing: 0.03em;
            color: #fff;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 7px 16px;
            border-radius: 999px;
        }
        .sound-btn {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #fff;
            border-radius: 999px;
            padding: 7px 14px;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
        }

        .hud-bar {
            width: 100%;
            max-width: 960px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 12px;
        }
        .hud-box {
            background: rgba(15, 22, 46, 0.82);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 10px 14px;
            text-align: center;
        }
        .hud-box small {
            display: block;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: rgba(241, 245, 249, 0.55);
            margin-bottom: 2px;
        }
        .hud-box strong {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--cyan);
        }

        .stage-wrap {
            position: relative;
            width: 100%;
            max-width: 960px;
            aspect-ratio: 16 / 9;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid rgba(52, 209, 191, 0.28);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.55);
            background: #0a1024;
        }
        canvas {
            width: 100%;
            height: 100%;
            display: block;
        }

        .overlay-screen {
            position: absolute;
            inset: 0;
            background: rgba(7, 10, 22, 0.86);
            backdrop-filter: blur(8px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
            text-align: center;
            z-index: 10;
        }
        .overlay-screen.hidden { display: none; }
        .overlay-screen h1 {
            font-size: clamp(1.6rem, 3.8vw, 2.5rem);
            font-weight: 800;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #fff, var(--cyan), var(--purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .overlay-screen p {
            color: rgba(241, 245, 249, 0.75);
            max-width: 520px;
            font-size: 0.92rem;
            margin-bottom: 18px;
            line-height: 1.5;
        }
        .btn-play {
            background: linear-gradient(135deg, var(--blue), #4f46e5);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 13px 28px;
            font-family: inherit;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 8px 26px rgba(52, 84, 209, 0.45);
        }
        .btn-play:hover { transform: translateY(-2px); }

        .score-form {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
            margin: 10px 0 14px;
        }
        .score-form input {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            font-family: inherit;
            font-size: 0.92rem;
            min-width: 200px;
            user-select: text;
            -webkit-user-select: text;
        }
        .save-status {
            font-size: 0.84rem;
            min-height: 20px;
            margin-bottom: 10px;
            color: var(--cyan);
        }

        .mobile-controls {
            display: none;
            width: 100%;
            max-width: 960px;
            margin-top: 12px;
            justify-content: space-between;
            gap: 12px;
        }
        .ctrl-group { display: flex; gap: 10px; }
        .touch-btn {
            width: 64px;
            height: 54px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            font-size: 1.3rem;
            font-weight: 800;
            touch-action: manipulation;
        }
        .touch-btn.jump {
            width: 112px;
            background: rgba(52, 209, 191, 0.22);
            border-color: rgba(52, 209, 191, 0.45);
        }

        .leaderboard-card {
            width: 100%;
            max-width: 960px;
            margin-top: 18px;
            background: rgba(15, 22, 46, 0.78);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 18px 22px;
        }
        .leaderboard-card h2 {
            font-size: 1rem;
            margin-bottom: 12px;
            color: var(--cyan);
        }
        .lb-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.86rem;
        }
        .lb-table th, .lb-table td {
            padding: 8px 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            text-align: left;
        }
        .lb-table th { color: rgba(241, 245, 249, 0.55); font-weight: 600; }

        @media (max-width: 780px) {
            .hud-bar { grid-template-columns: repeat(2, 1fr); }
            .mobile-controls { display: flex; }
        }
    </style>
</head>
<body>

    <div class="game-topbar">
        <a href="index.php" class="back-link">← Volver a ConviveSeguro</a>
        <div class="game-title-pill">🕹️ Plataformas 67 · Modo Secreto</div>
        <button type="button" class="sound-btn" id="soundToggleBtn">🔊 Sonido: ON</button>
    </div>

    <div class="hud-bar">
        <div class="hud-box"><small>Puntuación</small><strong id="hudScore">0</strong></div>
        <div class="hud-box"><small>Vidas</small><strong id="hudLives">❤️❤️❤️</strong></div>
        <div class="hud-box"><small>Nivel</small><strong id="hudLevel">1</strong></div>
        <div class="hud-box"><small>Combo</small><strong id="hudCombo">x1</strong></div>
    </div>

    <div class="stage-wrap">
        <canvas id="gameCanvas" width="960" height="540"></canvas>

        <div class="overlay-screen" id="startScreen">
            <h1>PLATAFORMAS 67</h1>
            <p>Usa <strong>← →</strong> o <strong>A / D</strong> para moverte y <strong>Espacio / W / ↑</strong> para saltar (con doble salto). Recoge esferas luminosas, evita drones y llega a la meta azul de cada nivel.</p>
            <button type="button" class="btn-play" id="startBtn">Iniciar partida ▶</button>
        </div>

        <div class="overlay-screen hidden" id="endScreen">
            <h1 id="endTitle">Fin de la partida</h1>
            <p id="endSubtitle">¡Buen intento! Guarda tu récord en la tabla global.</p>
            <form class="score-form" id="saveScoreForm">
                <input type="text" id="playerNameInput" maxlength="35" placeholder="Tu apodo (máx. 35 letras)" required>
                <button type="submit" class="btn-play" id="saveScoreBtn">Guardar récord</button>
            </form>
            <div class="save-status" id="saveStatus"></div>
            <button type="button" class="btn-play" id="restartBtn" style="background: rgba(255,255,255,0.12); box-shadow: none;">Jugar de nuevo ↻</button>
        </div>
    </div>

    <div class="mobile-controls">
        <div class="ctrl-group">
            <button type="button" class="touch-btn" id="btnLeft" aria-label="Izquierda">◀</button>
            <button type="button" class="touch-btn" id="btnRight" aria-label="Derecha">▶</button>
        </div>
        <button type="button" class="touch-btn jump" id="btnJump">SALTAR</button>
    </div>

    <div class="leaderboard-card">
        <h2>🏆 Top 10 Mejores Puntuaciones</h2>
        <table class="lb-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Jugador</th>
                    <th>Puntos</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody id="leaderboardBody">
                <tr><td colspan="4">Cargando tabla...</td></tr>
            </tbody>
        </table>
    </div>

    <script>
    (function() {
        const GAME_CSRF = <?= json_encode($gameCsrfToken, JSON_UNESCAPED_UNICODE) ?>;
        const canvas = document.getElementById('gameCanvas');
        const ctx = canvas.getContext('2d');

        const hudScore = document.getElementById('hudScore');
        const hudLives = document.getElementById('hudLives');
        const hudLevel = document.getElementById('hudLevel');
        const hudCombo = document.getElementById('hudCombo');

        const startScreen = document.getElementById('startScreen');
        const endScreen = document.getElementById('endScreen');
        const endTitle = document.getElementById('endTitle');
        const endSubtitle = document.getElementById('endSubtitle');
        const saveScoreForm = document.getElementById('saveScoreForm');
        const playerNameInput = document.getElementById('playerNameInput');
        const saveScoreBtn = document.getElementById('saveScoreBtn');
        const saveStatus = document.getElementById('saveStatus');
        const leaderboardBody = document.getElementById('leaderboardBody');
        const soundBtn = document.getElementById('soundToggleBtn');

        let soundOn = true;
        let audioCtx = null;

        function beep(freq, dur = 0.08, type = 'sine', vol = 0.06) {
            if (!soundOn) return;
            try {
                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = type;
                osc.frequency.value = freq;
                gain.gain.value = vol;
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start();
                gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + dur);
                osc.stop(audioCtx.currentTime + dur);
            } catch (e) {}
        }

        soundBtn.addEventListener('click', () => {
            soundOn = !soundOn;
            soundBtn.textContent = soundOn ? '🔊 Sonido: ON' : '🔇 Sonido: OFF';
        });

        const keys = { left: false, right: false };
        let running = false;
        let score = 0;
        let lives = 3;
        let level = 1;
        let combo = 1;
        let scoreSaved = false;
        let cameraX = 0;

        const player = {
            x: 60, y: 360, w: 32, h: 42,
            vx: 0, vy: 0,
            onGround: false, jumpsLeft: 2,
            invuln: 0
        };

        let platforms = [];
        let coins = [];
        let enemies = [];
        let goal = { x: 2000, y: 340, w: 46, h: 72 };
        let particles = [];

        function buildLevel(lvl) {
            platforms = [
                { x: 0, y: 450, w: 340, h: 90 },
                { x: 400, y: 390, w: 180, h: 24 },
                { x: 640, y: 330, w: 190, h: 24 },
                { x: 900, y: 420, w: 260, h: 120 },
                { x: 1230, y: 350, w: 170, h: 24 },
                { x: 1470, y: 280, w: 180, h: 24 },
                { x: 1720, y: 380, w: 380, h: 160 }
            ];
            coins = [];
            platforms.forEach((p, idx) => {
                if (idx === 0) return;
                const count = 2 + (idx % 2);
                for (let i = 0; i < count; i++) {
                    coins.push({
                        x: p.x + 36 + i * 48,
                        y: p.y - 34,
                        r: 10,
                        collected: false
                    });
                }
            });

            const speed = 1.6 + lvl * 0.45;
            enemies = [
                { x: 930, y: 390, w: 30, h: 30, minX: 910, maxX: 1120, vx: speed },
                { x: 1490, y: 250, w: 30, h: 30, minX: 1475, maxX: 1615, vx: speed * 1.1 },
                { x: 1760, y: 350, w: 30, h: 30, minX: 1735, maxX: 1960, vx: speed * 1.15 }
            ];

            goal = { x: 2020, y: 308, w: 46, h: 72 };
            player.x = 60;
            player.y = 380;
            player.vx = 0;
            player.vy = 0;
            player.jumpsLeft = 2;
            player.invuln = 40;
            cameraX = 0;
            updateHud();
        }

        function updateHud() {
            hudScore.textContent = score.toLocaleString('es-MX');
            hudLives.textContent = '❤️'.repeat(Math.max(0, lives)) || '💀';
            hudLevel.textContent = String(level);
            hudCombo.textContent = 'x' + combo;
        }

        function spawnParticles(x, y, color) {
            for (let i = 0; i < 10; i++) {
                particles.push({
                    x, y,
                    vx: (Math.random() - 0.5) * 6,
                    vy: (Math.random() - 0.5) * 6,
                    life: 24,
                    color
                });
            }
        }

        function jump() {
            if (!running) return;
            if (player.jumpsLeft > 0) {
                player.vy = -12.6;
                player.onGround = false;
                player.jumpsLeft--;
                beep(player.jumpsLeft === 1 ? 420 : 560, 0.08, 'triangle');
            }
        }

        function damagePlayer() {
            if (player.invuln > 0) return;
            lives--;
            combo = 1;
            player.invuln = 75;
            spawnParticles(player.x + 16, player.y + 20, '#fb7185');
            beep(180, 0.16, 'sawtooth', 0.08);
            updateHud();
            if (lives <= 0) {
                finishGame(false);
            } else {
                player.x = Math.max(40, player.x - 90);
                player.y = 260;
                player.vy = -6;
            }
        }

        function finishGame(won) {
            running = false;
            scoreSaved = false;
            saveStatus.textContent = '';
            saveScoreBtn.disabled = false;
            endTitle.textContent = won ? '¡Victoria Galáctica!' : 'Fin de la partida';
            endSubtitle.textContent = `Lograste ${score.toLocaleString('es-MX')} puntos en el nivel ${level}. Registra tu nombre en el Top 10.`;
            endScreen.classList.remove('hidden');
            loadLeaderboard();
        }

        function update() {
            if (!running) return;

            const accel = 5.4;
            if (keys.left) player.vx = -accel;
            else if (keys.right) player.vx = accel;
            else player.vx *= 0.78;

            player.vy += 0.62;
            player.x += player.vx;
            player.y += player.vy;

            if (player.x < 0) player.x = 0;
            if (player.invuln > 0) player.invuln--;

            player.onGround = false;
            for (const p of platforms) {
                if (
                    player.x + player.w > p.x &&
                    player.x < p.x + p.w &&
                    player.y + player.h >= p.y &&
                    player.y + player.h - player.vy <= p.y + 14 &&
                    player.vy >= 0
                ) {
                    player.y = p.y - player.h;
                    player.vy = 0;
                    player.onGround = true;
                    player.jumpsLeft = 2;
                }
            }

            if (player.y > canvas.height + 60) {
                damagePlayer();
                if (running) {
                    player.x = 60;
                    player.y = 350;
                    player.vy = 0;
                }
            }

            for (const c of coins) {
                if (c.collected) continue;
                const dx = (player.x + player.w / 2) - c.x;
                const dy = (player.y + player.h / 2) - c.y;
                if (Math.hypot(dx, dy) < c.r + 20) {
                    c.collected = true;
                    score += 50 * combo;
                    combo = Math.min(8, combo + 1);
                    spawnParticles(c.x, c.y, '#fbbf24');
                    beep(740, 0.07, 'sine');
                    updateHud();
                }
            }

            for (const en of enemies) {
                en.x += en.vx;
                if (en.x < en.minX || en.x + en.w > en.maxX) en.vx *= -1;
                if (
                    player.x < en.x + en.w &&
                    player.x + player.w > en.x &&
                    player.y < en.y + en.h &&
                    player.y + player.h > en.y
                ) {
                    if (player.vy > 2 && player.y + player.h - player.vy <= en.y + 14) {
                        en.y = 9999;
                        player.vy = -10;
                        score += 150 * combo;
                        spawnParticles(en.x + 15, en.y + 15, '#34d1bf');
                        beep(620, 0.09, 'square');
                        updateHud();
                    } else {
                        damagePlayer();
                    }
                }
            }

            if (
                player.x < goal.x + goal.w &&
                player.x + player.w > goal.x &&
                player.y < goal.y + goal.h &&
                player.y + player.h > goal.y
            ) {
                score += 300 * level;
                level++;
                beep(880, 0.14, 'triangle');
                if (level > 4) {
                    finishGame(true);
                } else {
                    buildLevel(level);
                }
            }

            particles = particles.filter(pt => {
                pt.x += pt.vx;
                pt.y += pt.vy;
                pt.life--;
                return pt.life > 0;
            });

            const targetCam = Math.max(0, player.x - canvas.width * 0.35);
            cameraX += (targetCam - cameraX) * 0.12;
        }

        function draw() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            const grad = ctx.createLinearGradient(0, 0, 0, canvas.height);
            grad.addColorStop(0, '#091026');
            grad.addColorStop(1, '#111d42');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            ctx.save();
            ctx.translate(-cameraX, 0);

            for (const p of platforms) {
                ctx.fillStyle = '#1e2c5c';
                ctx.fillRect(p.x, p.y, p.w, p.h);
                ctx.fillStyle = '#34d1bf';
                ctx.fillRect(p.x, p.y, p.w, 5);
            }

            for (const c of coins) {
                if (c.collected) continue;
                ctx.beginPath();
                ctx.arc(c.x, c.y, c.r, 0, Math.PI * 2);
                ctx.fillStyle = '#fbbf24';
                ctx.fill();
            }

            for (const en of enemies) {
                if (en.y > 1000) continue;
                ctx.fillStyle = '#fb7185';
                ctx.fillRect(en.x, en.y, en.w, en.h);
                ctx.fillStyle = '#fff';
                ctx.fillRect(en.x + 6, en.y + 8, 6, 6);
                ctx.fillRect(en.x + 18, en.y + 8, 6, 6);
            }

            ctx.fillStyle = '#60a5fa';
            ctx.fillRect(goal.x, goal.y, goal.w, goal.h);
            ctx.fillStyle = '#fff';
            ctx.font = 'bold 14px Inter, sans-serif';
            ctx.fillText('META', goal.x + 4, goal.y - 8);

            if (player.invuln % 6 < 4) {
                ctx.fillStyle = '#34d1bf';
                ctx.fillRect(player.x, player.y, player.w, player.h);
                ctx.fillStyle = '#070a14';
                ctx.fillRect(player.x + 7, player.y + 10, 6, 6);
                ctx.fillRect(player.x + 19, player.y + 10, 6, 6);
            }

            for (const pt of particles) {
                ctx.fillStyle = pt.color;
                ctx.fillRect(pt.x, pt.y, 4, 4);
            }

            ctx.restore();
        }

        function loop() {
            update();
            draw();
            requestAnimationFrame(loop);
        }

        function startGame() {
            score = 0;
            lives = 3;
            level = 1;
            combo = 1;
            startScreen.classList.add('hidden');
            endScreen.classList.add('hidden');
            buildLevel(1);
            running = true;
        }

        document.getElementById('startBtn').addEventListener('click', startGame);
        document.getElementById('restartBtn').addEventListener('click', startGame);

        window.addEventListener('keydown', (e) => {
            if (e.code === 'ArrowLeft' || e.code === 'KeyA') keys.left = true;
            if (e.code === 'ArrowRight' || e.code === 'KeyD') keys.right = true;
            if (e.code === 'Space' || e.code === 'ArrowUp' || e.code === 'KeyW') {
                if (running) e.preventDefault();
                jump();
            }
        });
        window.addEventListener('keyup', (e) => {
            if (e.code === 'ArrowLeft' || e.code === 'KeyA') keys.left = false;
            if (e.code === 'ArrowRight' || e.code === 'KeyD') keys.right = false;
        });

        function bindHold(el, prop) {
            el.addEventListener('pointerdown', (e) => { e.preventDefault(); keys[prop] = true; });
            el.addEventListener('pointerup', () => { keys[prop] = false; });
            el.addEventListener('pointerleave', () => { keys[prop] = false; });
            el.addEventListener('pointercancel', () => { keys[prop] = false; });
        }
        bindHold(document.getElementById('btnLeft'), 'left');
        bindHold(document.getElementById('btnRight'), 'right');
        document.getElementById('btnJump').addEventListener('pointerdown', (e) => { e.preventDefault(); jump(); });

        async function loadLeaderboard() {
            try {
                const res = await fetch('juego.php?action=get_scores');
                const rows = await res.json();
                leaderboardBody.innerHTML = '';
                if (!Array.isArray(rows) || rows.length === 0) {
                    leaderboardBody.innerHTML = '<tr><td colspan="4">Aún no hay puntuaciones registradas.</td></tr>';
                    return;
                }
                rows.forEach((r, idx) => {
                    const tr = document.createElement('tr');
                    const tdRank = document.createElement('td');
                    tdRank.textContent = String(idx + 1);
                    const tdName = document.createElement('td');
                    tdName.textContent = r.nombre || 'Anónimo';
                    const tdPts = document.createElement('td');
                    tdPts.textContent = Number(r.puntuacion || 0).toLocaleString('es-MX');
                    tdPts.style.color = '#34d1bf';
                    tdPts.style.fontWeight = '700';
                    const tdDate = document.createElement('td');
                    tdDate.textContent = r.fecha_fmt || '';
                    tr.append(tdRank, tdName, tdPts, tdDate);
                    leaderboardBody.appendChild(tr);
                });
            } catch (e) {
                leaderboardBody.innerHTML = '<tr><td colspan="4">No se pudo cargar la tabla.</td></tr>';
            }
        }

        saveScoreForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (scoreSaved) return;
            const nombre = playerNameInput.value.trim();
            if (!nombre) return;
            saveScoreBtn.disabled = true;
            saveStatus.textContent = 'Guardando récord...';
            try {
                const res = await fetch('juego.php?action=save_score', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': GAME_CSRF
                    },
                    body: JSON.stringify({ nombre, puntuacion: score, csrf_token: GAME_CSRF })
                });
                const json = await res.json();
                if (json.status === 'ok') {
                    scoreSaved = true;
                    saveStatus.textContent = '¡Récord guardado en la base de datos!';
                    loadLeaderboard();
                } else {
                    saveScoreBtn.disabled = false;
                    saveStatus.textContent = json.msg || 'No se pudo guardar.';
                }
            } catch (err) {
                saveScoreBtn.disabled = false;
                saveStatus.textContent = 'Error de conexión al guardar.';
            }
        });

        loadLeaderboard();
        buildLevel(1);
        requestAnimationFrame(loop);
    })();
    </script>
</body>
</html>

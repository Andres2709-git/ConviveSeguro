<?php
require_once __DIR__ . '/db.php';

$action = filter_input(INPUT_GET, 'action', FILTER_UNSAFE_RAW);

// Guarda puntuacion de CamaRUN en MySQL usando PDO preparado y validacion de lista blanca
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $action === 'save_score') {
    header('Content-Type: application/json; charset=utf-8');

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'msg' => 'Solicitud inválida.']);
        exit;
    }

    $token = is_string($data['csrf_token'] ?? null) ? $data['csrf_token'] : ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf($token)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'msg' => 'Tu sesión expiró. Recarga el juego.']);
        exit;
    }

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['status' => 'error', 'msg' => 'Base de datos no disponible en este momento.']);
        exit;
    }

    $nombre = sanitize_text(is_string($data['nombre'] ?? null) ? $data['nombre'] : '', 35, false);
    if ($nombre === '' || preg_match('/^[\p{L}\p{N}\s._\-]+$/u', $nombre) !== 1) {
        $nombre = 'Camarón Pro';
    }

    $modosValidos = ['Modo Toño', 'Modo Machorra', 'Los 42 de Toto'];
    $modo = sanitize_text(is_string($data['modo'] ?? null) ? $data['modo'] : 'Modo Toño', 30, false);
    if (!in_array($modo, $modosValidos, true)) {
        $modo = 'Modo Toño';
    }

    $puntuacion = sanitize_int($data['puntuacion'] ?? 0, 0, 9999999);

    if ($puntuacion >= 1000) {
        $rango = 'Boleto de Oro';
    } elseif ($puntuacion >= 100) {
        $rango = 'Combi de Plata';
    } else {
        $rango = 'Combi de Bronce';
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO puntuaciones_camarun (nombre, modo, puntuacion, rango) VALUES (:nombre, :modo, :puntuacion, :rango)");
        $stmt->execute([
            ':nombre' => $nombre,
            ':modo' => $modo,
            ':puntuacion' => $puntuacion,
            ':rango' => $rango,
        ]);
        echo json_encode([
            'status' => 'ok',
            'nombre' => $nombre,
            'modo' => $modo,
            'puntuacion' => $puntuacion,
            'rango' => $rango,
        ]);
    } catch (Throwable $e) {
        error_log('Error al guardar puntuacion CamaRUN: ' . $e->getMessage());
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
            $stmt = $pdo->query("SELECT nombre, modo, puntuacion, rango, DATE_FORMAT(fecha, '%d/%m %H:%i') AS fecha_fmt FROM puntuaciones_camarun ORDER BY puntuacion DESC, id ASC LIMIT 10");
            $scores = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            error_log('Error al consultar ranking CamaRUN: ' . $e->getMessage());
        }
    }
    echo json_encode($scores, JSON_UNESCAPED_UNICODE);
    exit;
}

$camarunCsrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="description" content="CamaRUN: minijuego arcade pixel-art retro oculto en ConviveSeguro.">
    <title>CamaRUN 🦐 · Arcade Retro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-night: #120b1f;
            --cabinet: #1d1433;
            --orange: #ff7a1a;
            --gold: #ffd43b;
            --silver: #d6e2f0;
            --bronze: #d97736;
            --mint: #38f2b8;
            --coral: #ff4d6d;
            --cream: #fff6e5;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            user-select: none;
            -webkit-user-select: none;
        }

        body {
            font-family: 'Press Start 2P', 'Courier New', monospace;
            background-color: var(--bg-night);
            background-image:
                radial-gradient(circle at 20% 10%, rgba(255, 122, 26, 0.16), transparent 45%),
                radial-gradient(circle at 80% 15%, rgba(56, 242, 184, 0.12), transparent 45%),
                repeating-linear-gradient(0deg, rgba(255,255,255,0.02) 0px, rgba(255,255,255,0.02) 2px, transparent 2px, transparent 4px);
            color: var(--cream);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 14px;
            image-rendering: pixelated;
        }

        .retro-topbar {
            width: 100%;
            max-width: 820px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .pixel-btn {
            font-family: inherit;
            font-size: 10px;
            line-height: 1.4;
            padding: 10px 14px;
            color: var(--cream);
            background: #2b1d4d;
            border: 3px solid #6b4cb5;
            box-shadow: 0 4px 0 #100920;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: transform 0.08s ease;
        }
        .pixel-btn:hover {
            background: #3a2768;
            border-color: var(--mint);
        }
        .pixel-btn:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 #100920;
        }
        .pixel-btn.primary {
            background: var(--orange);
            border-color: #ffc078;
            color: #1c0c02;
        }
        .pixel-btn.primary:hover { background: #ff923b; }
        .pixel-btn.toto {
            background: #7c2ae8;
            border-color: var(--gold);
            color: var(--gold);
        }

        .logo-badge {
            font-size: 14px;
            color: var(--orange);
            text-shadow: 3px 3px 0 #2d0b1a;
            letter-spacing: 1px;
        }

        .arcade-shell {
            width: 100%;
            max-width: 820px;
            background: var(--cabinet);
            border: 4px solid #4c3582;
            box-shadow: 0 0 0 4px #0b0616, 0 18px 40px rgba(0, 0, 0, 0.65);
            padding: 12px;
        }

        .hud-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }
        .hud-cell {
            background: #0d0818;
            border: 3px solid #35245e;
            padding: 8px 10px;
            text-align: center;
        }
        .hud-cell small {
            display: block;
            font-size: 8px;
            color: #9f8cd1;
            margin-bottom: 5px;
        }
        .hud-cell strong {
            font-size: 11px;
            color: var(--gold);
        }

        .screen-frame {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            max-height: 540px;
            background: #141838;
            border: 4px solid #090512;
            overflow: hidden;
            touch-action: manipulation;
        }

        canvas {
            width: 100%;
            height: 100%;
            display: block;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
            cursor: pointer;
        }

        .crt-lines {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: repeating-linear-gradient(
                180deg,
                rgba(0, 0, 0, 0) 0px,
                rgba(0, 0, 0, 0) 3px,
                rgba(0, 0, 0, 0.15) 3px,
                rgba(0, 0, 0, 0.15) 4px
            );
            z-index: 3;
        }

        .retro-overlay {
            position: absolute;
            inset: 0;
            z-index: 5;
            background: rgba(12, 8, 26, 0.92);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 18px;
            text-align: center;
            overflow-y: auto;
        }
        .retro-overlay.hidden { display: none; }

        .retro-title {
            font-size: clamp(18px, 4vw, 30px);
            color: var(--orange);
            text-shadow: 4px 4px 0 #4d131f;
            margin-bottom: 10px;
        }
        .retro-sub {
            font-size: 9px;
            line-height: 1.7;
            color: #d7cef5;
            max-width: 560px;
            margin-bottom: 16px;
        }

        .modes-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            width: 100%;
            max-width: 720px;
            margin-bottom: 14px;
        }
        .mode-card {
            background: #1e1538;
            border: 3px solid #523b8f;
            padding: 12px 10px;
            cursor: pointer;
            text-align: left;
            transition: transform 0.1s ease, border-color 0.15s ease;
        }
        .mode-card:hover {
            transform: translateY(-3px);
            border-color: var(--mint);
            background: #271b48;
        }
        .mode-card.special {
            border-color: var(--gold);
            background: #291746;
        }
        .mode-card h3 {
            font-size: 10px;
            color: var(--gold);
            margin-bottom: 8px;
            line-height: 1.4;
        }
        .mode-card p {
            font-size: 8px;
            line-height: 1.65;
            color: #cbc2eb;
            margin-bottom: 10px;
        }
        .mode-tag {
            display: inline-block;
            font-size: 7px;
            padding: 4px 6px;
            background: rgba(56, 242, 184, 0.16);
            border: 2px solid var(--mint);
            color: var(--mint);
        }
        .mode-tag.hard {
            background: rgba(255, 77, 109, 0.16);
            border-color: var(--coral);
            color: var(--coral);
        }
        .mode-tag.toto {
            background: rgba(255, 212, 59, 0.16);
            border-color: var(--gold);
            color: var(--gold);
        }

        .legend-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            font-size: 8px;
            color: #b7addb;
            margin-top: 6px;
        }

        /* Pantalla de premio al perder */
        .trophy-card {
            background: #1a1130;
            border: 3px solid var(--orange);
            padding: 14px 18px;
            margin-bottom: 14px;
            max-width: 480px;
            width: 100%;
        }
        .trophy-canvas {
            width: 96px;
            height: 64px;
            margin: 0 auto 8px;
            display: block;
            image-rendering: pixelated;
        }
        .trophy-name {
            font-size: 13px;
            margin-bottom: 6px;
        }
        .trophy-name.bronce { color: var(--bronze); }
        .trophy-name.plata { color: var(--silver); }
        .trophy-name.oro { color: var(--gold); text-shadow: 0 0 10px rgba(255, 212, 59, 0.6); }

        .retro-form {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
            margin-bottom: 10px;
        }
        .retro-form input {
            font-family: inherit;
            font-size: 10px;
            padding: 10px 12px;
            background: #0b0716;
            color: var(--cream);
            border: 3px solid #6b4cb5;
            min-width: 210px;
            user-select: text;
            -webkit-user-select: text;
        }
        .save-feedback {
            font-size: 8px;
            min-height: 16px;
            color: var(--mint);
            margin-bottom: 12px;
        }

        .tap-hint {
            margin-top: 10px;
            font-size: 8px;
            color: #9e91c9;
            text-align: center;
            line-height: 1.6;
        }

        .ranking-box {
            width: 100%;
            max-width: 820px;
            margin-top: 16px;
            background: var(--cabinet);
            border: 4px solid #4c3582;
            padding: 14px;
        }
        .ranking-box h2 {
            font-size: 11px;
            color: var(--gold);
            margin-bottom: 12px;
        }
        .rank-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8px;
        }
        .rank-table th, .rank-table td {
            padding: 8px 6px;
            border-bottom: 2px solid #2d2050;
            text-align: left;
            line-height: 1.5;
        }
        .rank-table th { color: #9f8cd1; }

        @media (max-width: 720px) {
            .modes-grid { grid-template-columns: 1fr; }
            .hud-strip { grid-template-columns: repeat(2, 1fr); }
            .screen-frame { aspect-ratio: 3 / 4; max-height: 70vh; }
        }
    </style>
</head>
<body>

    <div class="retro-topbar">
        <a href="index.php" class="pixel-btn">◀ VOLVER</a>
        <div class="logo-badge">🦐 CamaRUN 8-BIT</div>
        <button type="button" class="pixel-btn" id="soundBtn">🔊 SFX: ON</button>
    </div>

    <div class="arcade-shell">
        <div class="hud-strip">
            <div class="hud-cell"><small>PUNTOS</small><strong id="hudScore">0</strong></div>
            <div class="hud-cell"><small>VIDAS</small><strong id="hudLives">❤️❤️❤️</strong></div>
            <div class="hud-cell"><small>MODO</small><strong id="hudMode">TOÑO</strong></div>
            <div class="hud-cell"><small>MULT.</small><strong id="hudMult">x1</strong></div>
        </div>

        <div class="screen-frame" id="screenFrame">
            <canvas id="gameCanvas" width="480" height="360"></canvas>
            <div class="crt-lines" aria-hidden="true"></div>

            <!-- Pantalla de inicio y seleccion de modo -->
            <div class="retro-overlay" id="menuOverlay">
                <h1 class="retro-title">🦐 CamaRUN 🚐</h1>
                <p class="retro-sub">
                    Esquiva los camarones que caen del cielo y suma puntos.<br>
                    Toca la pantalla (o pulsa ESPACIO / CLIC) para cambiar de dirección.
                </p>

                <div class="modes-grid">
                    <button type="button" class="mode-card" data-mode="tono">
                        <h3>MODO TOÑO</h3>
                        <p>Menos combis y camarones bajando del cielo. Ganas puntos al tocar la pantalla. La Comida Pro (Tacos de Piña) cae del cielo y solo recupera vida.</p>
                        <span class="mode-tag">FÁCIL · 3 VIDAS</span>
                    </button>

                    <button type="button" class="mode-card" data-mode="machorra">
                        <h3>MODO MACHORRA</h3>
                        <p>Camarones mucho más rápidos. Tocar NO da puntos: junta Boletos de Combi o Tacos de Piña a los lados (+10 pts y +1 vida).</p>
                        <span class="mode-tag hard">DIFÍCIL · 3 VIDAS</span>
                    </button>

                    <button type="button" class="mode-card special" data-mode="toto">
                        <h3>LOS 42 DE TOTO</h3>
                        <p>Modo especial con multiplicador x5 en todos tus puntos y 5 vidas totales. ¡A por el Boleto de Oro!</p>
                        <span class="mode-tag toto">x5 PTS · 5 VIDAS</span>
                    </button>
                </div>

                <div class="legend-row">
                    <span>&lt; 100 pts: 🚐 Combi Bronce</span>
                    <span>100-999 pts: 🚐 Combi Plata</span>
                    <span>1000+ pts: 🎫 Boleto de Oro</span>
                </div>
            </div>

            <!-- Pantalla Game Over con premio Combi / Boleto de Oro -->
            <div class="retro-overlay hidden" id="gameOverOverlay">
                <h2 class="retro-title" style="font-size: 20px;">GAME OVER</h2>

                <div class="trophy-card">
                    <canvas id="trophyCanvas" class="trophy-canvas" width="48" height="32"></canvas>
                    <div id="trophyName" class="trophy-name bronce">🚐 COMBI DE BRONCE</div>
                    <p id="trophyDesc" class="retro-sub" style="margin-bottom: 0;"></p>
                </div>

                <form class="retro-form" id="saveForm">
                    <input type="text" id="playerNick" maxlength="35" placeholder="TU APODO..." required>
                    <button type="submit" class="pixel-btn primary" id="saveBtn">GUARDAR</button>
                </form>
                <div class="save-feedback" id="saveFeedback"></div>

                <div style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
                    <button type="button" class="pixel-btn primary" id="retryBtn">↻ REINTENTAR</button>
                    <button type="button" class="pixel-btn" id="menuBtn">☰ MODOS</button>
                </div>
            </div>
        </div>

        <p class="tap-hint">
            CONTROLES: TOCA LA PANTALLA / CLIC / ESPACIO para girar · FLECHAS ← → para elegir lado · 🌮🍍 Taco de Piña = Vida · 🎫 Boleto = Puntos
        </p>
    </div>

    <div class="ranking-box">
        <h2>🏆 TOP 10 CAMARUN (MYSQL)</h2>
        <div style="overflow-x: auto;">
            <table class="rank-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>JUGADOR</th>
                        <th>MODO</th>
                        <th>PTS</th>
                        <th>PREMIO</th>
                    </tr>
                </thead>
                <tbody id="rankBody">
                    <tr><td colspan="5">CARGANDO...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function() {
        const CSRF_TOKEN = <?= json_encode($camarunCsrf, JSON_UNESCAPED_UNICODE) ?>;
        const canvas = document.getElementById('gameCanvas');
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = false;

        const trophyCanvas = document.getElementById('trophyCanvas');
        const tCtx = trophyCanvas.getContext('2d');
        tCtx.imageSmoothingEnabled = false;

        const hudScore = document.getElementById('hudScore');
        const hudLives = document.getElementById('hudLives');
        const hudMode = document.getElementById('hudMode');
        const hudMult = document.getElementById('hudMult');
        const menuOverlay = document.getElementById('menuOverlay');
        const gameOverOverlay = document.getElementById('gameOverOverlay');
        const trophyName = document.getElementById('trophyName');
        const trophyDesc = document.getElementById('trophyDesc');
        const saveForm = document.getElementById('saveForm');
        const playerNick = document.getElementById('playerNick');
        const saveBtn = document.getElementById('saveBtn');
        const saveFeedback = document.getElementById('saveFeedback');
        const rankBody = document.getElementById('rankBody');
        const soundBtn = document.getElementById('soundBtn');

        // Sonidos chiptune 8-bit
        let sfxOn = true;
        let audioCtx = null;

        function playTone(freq, dur, type = 'square', vol = 0.05) {
            if (!sfxOn) return;
            try {
                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = type;
                osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
                gain.gain.setValueAtTime(vol, audioCtx.currentTime);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start();
                gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + dur);
                osc.stop(audioCtx.currentTime + dur);
            } catch (e) {}
        }

        function sfxTurn() { playTone(520, 0.05, 'square', 0.04); }
        function sfxTicket() {
            playTone(660, 0.06, 'square', 0.05);
            setTimeout(() => playTone(990, 0.09, 'square', 0.05), 55);
        }
        function sfxTaco() {
            playTone(523, 0.07, 'triangle', 0.06);
            setTimeout(() => playTone(659, 0.07, 'triangle', 0.06), 65);
            setTimeout(() => playTone(784, 0.11, 'triangle', 0.06), 130);
        }
        function sfxHit() {
            playTone(170, 0.12, 'sawtooth', 0.07);
            setTimeout(() => playTone(110, 0.14, 'sawtooth', 0.06), 90);
        }
        function sfxGameOver() {
            playTone(330, 0.12, 'square', 0.06);
            setTimeout(() => playTone(262, 0.14, 'square', 0.06), 130);
            setTimeout(() => playTone(196, 0.24, 'square', 0.06), 270);
        }

        soundBtn.addEventListener('click', () => {
            sfxOn = !sfxOn;
            soundBtn.textContent = sfxOn ? '🔊 SFX: ON' : '🔇 SFX: OFF';
        });

        // Matrices pixel art
        const PALETTE = {
            'O': '#ff7a1a', 'L': '#ffb067', 'D': '#b83b14', 'R': '#ff3b5c',
            'K': '#140c1c', 'W': '#ffffff', 'Y': '#ffd43b', 'G': '#38f2b8',
            'T': '#e8b954', 'P': '#ffe66d', 'S': '#d6e2f0', 'B': '#cd7f32',
            'C': '#4ea8de', 'M': '#6c757d', 'V': '#2ec4b6'
        };

        // Camaron jugador (12x10)
        const SPRITE_PLAYER_1 = [
            '....OO......',
            '..OOLLO.....',
            '.OLLWKO.....',
            '.OLLLLOO....',
            '..ODLLLOO...',
            '...OOLLLOO..',
            '....OOLLOO..',
            '...O..O..O..',
            '..O...O...O.',
            '............'
        ];
        const SPRITE_PLAYER_2 = [
            '....OO......',
            '..OOLLO.....',
            '.OLLWKO.....',
            '.OLLLLOO....',
            '..ODLLLOO...',
            '...OOLLLOO..',
            '....OOLLOO..',
            '....O..O.O..',
            '.....O..O...',
            '............'
        ];

        // Camaron enemigo cayendo (12x10)
        const SPRITE_ENEMY_SHRIMP = [
            '...RRRR.....',
            '..RROORR....',
            '.RRKWKRRR...',
            '.RRRRRDRR...',
            '..RDRRRRR...',
            '...RRRRDR...',
            '..R.RRR.R...',
            '.R...R...R..',
            '............',
            '............'
        ];

        // Combi anaranjada pixel art (16x10)
        const SPRITE_COMBI = [
            '..OOOOOOOOOOOO..',
            '.OLLLLLLLLLLLL0.',
            '.OOWWWOOWWWOOOO.',
            '.OOCWWOOCCWOOOO.',
            '.OOOOOOOOOOOOOO.',
            '.OYYYYYYYYYYYYO.',
            '.OOOOOOOOOOOOOO.',
            '.ODDKDDOODDKDDO.',
            '..OKKO....OKKO..',
            '................'
        ].map(r => r.replace(/0/g, 'O'));

        // Taco de Pina / Comida Pro (12x9)
        const SPRITE_TACO = [
            '....GGPP....',
            '..GGPYYPGG..',
            '.GPYPOYPYPG.',
            '.TTTTTTTTTT.',
            'TTTDTTTTDTTT',
            'TTTTTTTTTTTT',
            '.TTDTTTTDTT.',
            '..TTTTTTTT..',
            '............'
        ];

        // Boleto de Combi (12x8)
        const SPRITE_TICKET = [
            '.YYYYYYYYYY.',
            'YOOOOOOOOOOY',
            'YOYYOYYOYYOY',
            '.OYYYYYYYYO.',
            'YOYYOYYOYYOY',
            'YOOOOOOOOOOY',
            '.YYYYYYYYYY.',
            '............'
        ];

        function drawSprite(targetCtx, sprite, x, y, scale, flipX = false, tint = null) {
            const rows = sprite.length;
            const cols = sprite[0].length;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const ch = sprite[r][c];
                    if (ch === '.' || !PALETTE[ch]) continue;
                    targetCtx.fillStyle = tint || PALETTE[ch];
                    const drawCol = flipX ? (cols - 1 - c) : c;
                    targetCtx.fillRect(Math.floor(x + drawCol * scale), Math.floor(y + r * scale), scale, scale);
                }
            }
        }

        function drawTrophyArt(tier) {
            tCtx.clearRect(0, 0, trophyCanvas.width, trophyCanvas.height);
            if (tier === 'oro') {
                // Boleto de oro gigante pixel art
                tCtx.fillStyle = '#332200';
                tCtx.fillRect(4, 4, 40, 24);
                tCtx.fillStyle = '#ffd43b';
                tCtx.fillRect(6, 6, 36, 20);
                tCtx.fillStyle = '#fff3b0';
                tCtx.fillRect(8, 8, 32, 4);
                // Recortes laterales de boleto
                tCtx.fillStyle = '#1a1130';
                tCtx.fillRect(4, 13, 3, 6);
                tCtx.fillRect(41, 13, 3, 6);
                // Estrella central
                tCtx.fillStyle = '#b45309';
                tCtx.fillRect(22, 11, 4, 10);
                tCtx.fillRect(19, 14, 10, 4);
            } else {
                // Combi anaranjada con marco bronce o plata
                const borderCol = tier === 'plata' ? '#d6e2f0' : '#cd7f32';
                tCtx.fillStyle = borderCol;
                tCtx.fillRect(2, 2, 44, 28);
                tCtx.fillStyle = '#1b1332';
                tCtx.fillRect(5, 5, 38, 22);
                drawSprite(tCtx, SPRITE_COMBI, 8, 7, 2, false);
                // Medallita en la esquina
                tCtx.fillStyle = borderCol;
                tCtx.fillRect(36, 6, 6, 6);
            }
        }

        // Configuracion exacta de los 3 modos solicitados
        const MODES = {
            tono: {
                key: 'tono',
                name: 'Modo Toño',
                short: 'TOÑO',
                lives: 3,
                maxLives: 3,
                mult: 1,
                tapGivesPoints: true,
                tapPoints: 5,
                hazardBaseSpeed: 1.9,
                hazardSpawnMs: 760,
                includeFallingCombi: true,
                tacoFromSides: false,
                tacoGivesPoints: false,
                tacoSpawnMs: 5600,
                ticketSpawnMs: 0 // En Modo Toño los puntos se obtienen al tocar la pantalla
            },
            machorra: {
                key: 'machorra',
                name: 'Modo Machorra',
                short: 'MACHORRA',
                lives: 3,
                maxLives: 3,
                mult: 1,
                tapGivesPoints: false,
                tapPoints: 0,
                hazardBaseSpeed: 3.55,
                hazardSpawnMs: 420,
                includeFallingCombi: false,
                tacoFromSides: true,
                tacoGivesPoints: true,
                tacoPoints: 10,
                tacoSpawnMs: 4200,
                ticketSpawnMs: 2100,
                ticketPoints: 25
            },
            toto: {
                key: 'toto',
                name: 'Los 42 de Toto',
                short: '42 TOTO',
                lives: 5,
                maxLives: 5,
                mult: 5,
                tapGivesPoints: true,
                tapPoints: 2,
                hazardBaseSpeed: 2.85,
                hazardSpawnMs: 520,
                includeFallingCombi: true,
                tacoFromSides: true,
                tacoGivesPoints: true,
                tacoPoints: 10,
                tacoSpawnMs: 4500,
                ticketSpawnMs: 2300,
                ticketPoints: 25
            }
        };

        let activeMode = MODES.tono;
        let gameState = 'menu'; // menu | playing | gameover
        let score = 0;
        let lives = 3;
        let scoreSaved = false;
        let lastTime = performance.now();
        let hazardTimer = 0;
        let tacoTimer = 0;
        let ticketTimer = 0;
        let elapsedPlay = 0;
        let lastTapPointAt = 0;
        let frameTick = 0;

        const GROUND_Y = 312;
        const player = {
            x: 220,
            y: GROUND_Y - 30,
            w: 36,
            h: 30,
            dir: 1,
            speed: 3.3,
            invuln: 0
        };

        let hazards = [];
        let tacos = [];
        let tickets = [];
        let popups = [];
        let stars = [];

        for (let i = 0; i < 36; i++) {
            stars.push({
                x: Math.floor(Math.random() * canvas.width),
                y: Math.floor(Math.random() * 190),
                size: Math.random() > 0.7 ? 3 : 2,
                phase: Math.random() * 6
            });
        }

        function addPopup(x, y, text, color) {
            popups.push({ x, y, text, color, life: 42 });
        }

        function updateHud() {
            hudScore.textContent = String(score);
            hudLives.textContent = '❤️'.repeat(Math.max(0, lives)) || '💀';
            hudMode.textContent = activeMode.short;
            hudMult.textContent = 'x' + activeMode.mult;
        }

        function startMode(modeKey) {
            activeMode = MODES[modeKey] || MODES.tono;
            score = 0;
            lives = activeMode.lives;
            scoreSaved = false;
            hazards = [];
            tacos = [];
            tickets = [];
            popups = [];
            hazardTimer = 0;
            tacoTimer = 0;
            ticketTimer = 0;
            elapsedPlay = 0;
            lastTapPointAt = 0;

            player.x = canvas.width / 2 - player.w / 2;
            player.dir = 1;
            player.speed = modeKey === 'machorra' ? 3.85 : (modeKey === 'toto' ? 3.7 : 3.25);
            player.invuln = 30;

            menuOverlay.classList.add('hidden');
            gameOverOverlay.classList.add('hidden');
            gameState = 'playing';
            updateHud();
            sfxTurn();
        }

        function triggerTurn(forcedDir = null) {
            if (gameState !== 'playing') return;
            const prevDir = player.dir;
            if (forcedDir === -1 || forcedDir === 1) {
                if (player.dir === forcedDir) return;
                player.dir = forcedDir;
            } else {
                player.dir *= -1;
            }

            sfxTurn();

            // En Modo Toño (y bonus leve en Los 42 de Toto), cambiar direccion al tocar da puntos
            if (activeMode.tapGivesPoints && prevDir !== player.dir) {
                const now = performance.now();
                if (now - lastTapPointAt >= 190) {
                    lastTapPointAt = now;
                    const gained = activeMode.tapPoints * activeMode.mult;
                    score += gained;
                    addPopup(player.x + 12, player.y - 6, `+${gained}`, '#38f2b8');
                    updateHud();
                }
            }
        }

        function spawnHazard() {
            const speedRamp = Math.min(2.1, elapsedPlay / 25000);
            const isCombi = activeMode.includeFallingCombi && Math.random() < 0.25;
            const w = isCombi ? 32 : 24;
            const h = isCombi ? 20 : 20;
            hazards.push({
                type: isCombi ? 'combi' : 'shrimp',
                x: 12 + Math.random() * (canvas.width - w - 24),
                y: -26,
                w,
                h,
                vy: activeMode.hazardBaseSpeed + speedRamp + Math.random() * 1.15
            });
        }

        function spawnTaco() {
            if (activeMode.tacoFromSides) {
                const onLeft = Math.random() < 0.5;
                tacos.push({
                    x: onLeft ? 14 : canvas.width - 40,
                    y: GROUND_Y - 26,
                    w: 24,
                    h: 18,
                    vy: 0,
                    ttl: 6500,
                    side: onLeft ? 'L' : 'R'
                });
            } else {
                tacos.push({
                    x: 20 + Math.random() * (canvas.width - 48),
                    y: -22,
                    w: 24,
                    h: 18,
                    vy: 1.9 + Math.random() * 0.6,
                    ttl: 9000,
                    side: null
                });
            }
        }

        function spawnTicket() {
            tickets.push({
                x: 20 + Math.random() * (canvas.width - 48),
                y: -22,
                w: 24,
                h: 16,
                vy: 2.35 + Math.random() * 0.8
            });
        }

        function rectsCollide(a, b) {
            return a.x < b.x + b.w && a.x + a.w > b.x && a.y < b.y + b.h && a.y + a.h > b.y;
        }

        function endGame() {
            gameState = 'gameover';
            sfxGameOver();

            let tier = 'bronce';
            let label = '🚐 COMBI DE BRONCE';
            let desc = `Sumaste ${score} pts en ${activeMode.name}. ¡Llega a 100 pts para la Combi de Plata!`;

            if (score >= 1000) {
                tier = 'oro';
                label = '🎫 BOLETO DE ORO';
                desc = `¡LEYENDA! ${score} pts en ${activeMode.name}. Ganaste el codiciado Boleto de Oro.`;
            } else if (score >= 100) {
                tier = 'plata';
                label = '🚐 COMBI DE PLATA';
                desc = `¡Gran corrida! ${score} pts en ${activeMode.name}. Llega a 1000 pts para el Boleto de Oro.`;
            }

            trophyName.className = 'trophy-name ' + tier;
            trophyName.textContent = label;
            trophyDesc.textContent = desc;
            drawTrophyArt(tier);

            saveBtn.disabled = false;
            saveFeedback.textContent = '';
            gameOverOverlay.classList.remove('hidden');
            loadRanking();
        }

        function update(dt) {
            frameTick++;
            if (gameState !== 'playing') return;

            elapsedPlay += dt;

            // Movimiento horizontal continuo del camaron
            player.x += player.dir * player.speed * (dt / 16.67);
            if (player.x <= 6) {
                player.x = 6;
                player.dir = 1;
            } else if (player.x + player.w >= canvas.width - 6) {
                player.x = canvas.width - 6 - player.w;
                player.dir = -1;
            }
            if (player.invuln > 0) player.invuln--;

            // Generacion de enemigos, tacos de pina y boletos
            const dynamicSpawn = Math.max(220, activeMode.hazardSpawnMs - Math.floor(elapsedPlay / 250));
            hazardTimer += dt;
            if (hazardTimer >= dynamicSpawn) {
                hazardTimer = 0;
                spawnHazard();
            }

            tacoTimer += dt;
            if (tacoTimer >= activeMode.tacoSpawnMs) {
                tacoTimer = 0;
                if (tacos.length < 2) spawnTaco();
            }

            if (activeMode.ticketSpawnMs > 0) {
                ticketTimer += dt;
                if (ticketTimer >= activeMode.ticketSpawnMs) {
                    ticketTimer = 0;
                    spawnTicket();
                }
            }

            // Actualizar peligros
            hazards = hazards.filter(h => {
                h.y += h.vy * (dt / 16.67);
                if (player.invuln === 0 && rectsCollide(player, h)) {
                    lives--;
                    player.invuln = 65;
                    sfxHit();
                    addPopup(player.x + 4, player.y - 10, '-1 VIDA', '#ff4d6d');
                    updateHud();
                    if (lives <= 0) endGame();
                    return false;
                }
                return h.y < canvas.height + 30;
            });

            // Actualizar Tacos de Pina (Comida Pro)
            tacos = tacos.filter(t => {
                t.y += t.vy * (dt / 16.67);
                t.ttl -= dt;
                if (rectsCollide(player, t)) {
                    sfxTaco();
                    if (lives < activeMode.maxLives) {
                        lives++;
                        addPopup(t.x, t.y - 8, '+1 VIDA', '#38f2b8');
                    } else {
                        addPopup(t.x, t.y - 8, 'VIDA FULL', '#ffd43b');
                    }
                    if (activeMode.tacoGivesPoints) {
                        const pts = (activeMode.tacoPoints || 10) * activeMode.mult;
                        score += pts;
                        addPopup(t.x, t.y - 22, `+${pts} PTS`, '#ffd43b');
                    }
                    updateHud();
                    return false;
                }
                return t.ttl > 0 && t.y < canvas.height + 24;
            });

            // Actualizar Boletos de Combi
            tickets = tickets.filter(tk => {
                tk.y += tk.vy * (dt / 16.67);
                if (rectsCollide(player, tk)) {
                    sfxTicket();
                    const pts = (activeMode.ticketPoints || 25) * activeMode.mult;
                    score += pts;
                    addPopup(tk.x, tk.y - 10, `+${pts} PTS`, '#ffd43b');
                    updateHud();
                    return false;
                }
                return tk.y < canvas.height + 24;
            });

            popups = popups.filter(p => {
                p.y -= 0.7;
                p.life--;
                return p.life > 0;
            });
        }

        function drawBackground() {
            // Cielo retro en bandas
            ctx.fillStyle = '#120e29';
            ctx.fillRect(0, 0, canvas.width, 130);
            ctx.fillStyle = '#1d1642';
            ctx.fillRect(0, 130, canvas.width, 100);
            ctx.fillStyle = '#2d1e57';
            ctx.fillRect(0, 230, canvas.width, 82);

            // Estrellas pixeladas
            for (const s of stars) {
                const blink = Math.sin(frameTick * 0.06 + s.phase) > -0.3;
                ctx.fillStyle = blink ? '#fff6cc' : '#6557a8';
                ctx.fillRect(s.x, s.y, s.size, s.size);
            }

            // Silueta pixelada de edificios retro al fondo
            ctx.fillStyle = '#181130';
            for (let x = 0; x < canvas.width; x += 48) {
                const h = 30 + ((x * 13) % 42);
                ctx.fillRect(x, GROUND_Y - h, 42, h);
                ctx.fillStyle = '#3c2b70';
                ctx.fillRect(x + 8, GROUND_Y - h + 8, 6, 6);
                ctx.fillRect(x + 24, GROUND_Y - h + 16, 6, 6);
                ctx.fillStyle = '#181130';
            }

            // Banqueta / calle pixel art
            ctx.fillStyle = '#3b2d5e';
            ctx.fillRect(0, GROUND_Y, canvas.width, canvas.height - GROUND_Y);
            ctx.fillStyle = '#ff7a1a';
            ctx.fillRect(0, GROUND_Y, canvas.width, 4);
            ctx.fillStyle = '#ffd43b';
            for (let x = 12; x < canvas.width; x += 44) {
                ctx.fillRect(x, GROUND_Y + 22, 22, 4);
            }
        }

        function draw() {
            drawBackground();

            // Tacos de Pina (Comida Pro)
            for (const t of tacos) {
                const bob = Math.sin(frameTick * 0.16) * 2;
                drawSprite(ctx, SPRITE_TACO, t.x, t.y + bob, 2, false);
                if (t.side && frameTick % 24 < 14) {
                    ctx.fillStyle = '#38f2b8';
                    ctx.font = '8px "Press Start 2P", monospace';
                    ctx.fillText(t.side === 'L' ? '▼' : '▼', t.x + 8, t.y - 6);
                }
            }

            // Boletos de Combi
            for (const tk of tickets) {
                drawSprite(ctx, SPRITE_TICKET, tk.x, tk.y, 2, false);
            }

            // Peligros cayendo del cielo
            for (const h of hazards) {
                if (h.type === 'combi') {
                    drawSprite(ctx, SPRITE_COMBI, h.x, h.y, 2, false);
                } else {
                    drawSprite(ctx, SPRITE_ENEMY_SHRIMP, h.x, h.y, 2, false);
                }
            }

            // Jugador camaron corriendo
            if (player.invuln % 6 < 4) {
                const sprite = (Math.floor(frameTick / 7) % 2 === 0) ? SPRITE_PLAYER_1 : SPRITE_PLAYER_2;
                drawSprite(ctx, sprite, player.x, player.y, 3, player.dir === -1);
            }

            // Textos flotantes retro
            ctx.font = '8px "Press Start 2P", monospace';
            for (const p of popups) {
                ctx.fillStyle = '#090512';
                ctx.fillText(p.text, Math.floor(p.x) + 1, Math.floor(p.y) + 1);
                ctx.fillStyle = p.color;
                ctx.fillText(p.text, Math.floor(p.x), Math.floor(p.y));
            }
        }

        function loop(now) {
            const dt = Math.min(50, now - lastTime);
            lastTime = now;
            update(dt);
            draw();
            requestAnimationFrame(loop);
        }

        // Eventos de seleccion de modo
        document.querySelectorAll('.mode-card').forEach(card => {
            card.addEventListener('click', () => startMode(card.dataset.mode));
        });

        document.getElementById('retryBtn').addEventListener('click', () => startMode(activeMode.key));
        document.getElementById('menuBtn').addEventListener('click', () => {
            gameState = 'menu';
            gameOverOverlay.classList.add('hidden');
            menuOverlay.classList.remove('hidden');
        });

        // Tocar la pantalla o hacer clic sobre el juego cambia la direccion del camaron
        canvas.addEventListener('pointerdown', (e) => {
            e.preventDefault();
            triggerTurn();
        });

        window.addEventListener('keydown', (e) => {
            if (gameState !== 'playing') return;
            if (e.code === 'Space' || e.code === 'ArrowUp' || e.code === 'KeyW') {
                e.preventDefault();
                triggerTurn();
            } else if (e.code === 'ArrowLeft' || e.code === 'KeyA') {
                e.preventDefault();
                triggerTurn(-1);
            } else if (e.code === 'ArrowRight' || e.code === 'KeyD') {
                e.preventDefault();
                triggerTurn(1);
            }
        });

        async function loadRanking() {
            try {
                const res = await fetch('camarun.php?action=get_scores');
                const rows = await res.json();
                rankBody.innerHTML = '';
                if (!Array.isArray(rows) || rows.length === 0) {
                    rankBody.innerHTML = '<tr><td colspan="5">SIN RÉCORDS TODAVÍA. ¡SÉ EL PRIMERO!</td></tr>';
                    return;
                }
                rows.forEach((r, idx) => {
                    const tr = document.createElement('tr');
                    const c1 = document.createElement('td'); c1.textContent = String(idx + 1);
                    const c2 = document.createElement('td'); c2.textContent = r.nombre || 'Jugador';
                    const c3 = document.createElement('td'); c3.textContent = r.modo || 'Modo Toño';
                    const c4 = document.createElement('td');
                    c4.textContent = String(r.puntuacion || 0);
                    c4.style.color = '#38f2b8';
                    const c5 = document.createElement('td'); c5.textContent = r.rango || '';
                    tr.append(c1, c2, c3, c4, c5);
                    rankBody.appendChild(tr);
                });
            } catch (err) {
                rankBody.innerHTML = '<tr><td colspan="5">NO SE PUDO CARGAR EL RANKING.</td></tr>';
            }
        }

        saveForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (scoreSaved) return;
            const nombre = playerNick.value.trim();
            if (!nombre) return;
            saveBtn.disabled = true;
            saveFeedback.textContent = 'GUARDANDO...';
            try {
                const res = await fetch('camarun.php?action=save_score', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF_TOKEN
                    },
                    body: JSON.stringify({
                        nombre,
                        modo: activeMode.name,
                        puntuacion: score,
                        csrf_token: CSRF_TOKEN
                    })
                });
                const json = await res.json();
                if (json.status === 'ok') {
                    scoreSaved = true;
                    saveFeedback.textContent = '¡RÉCORD GUARDADO EN MYSQL!';
                    loadRanking();
                } else {
                    saveBtn.disabled = false;
                    saveFeedback.textContent = json.msg || 'ERROR AL GUARDAR.';
                }
            } catch (err) {
                saveBtn.disabled = false;
                saveFeedback.textContent = 'ERROR DE CONEXIÓN.';
            }
        });

        loadRanking();
        requestAnimationFrame(loop);
    })();
    </script>
</body>
</html>

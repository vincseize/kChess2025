<?php
// content.php - Layout avec menu à gauche - Synchronisé JSON v0.99
require_once __DIR__ . '/config-loader.php';
require_once __DIR__ . '/local-only.php';   // ★ V1.7.6 : masquer outils dev hors localhost
$config = loadGameConfig();

$lang = $config['current_lang'] ?? 'fr';
$translations = $config['lang'][$lang];
// On récupère la config des horloges pour l'affichage initial
$botsClock = $config['bots_clock'] ?? [];
$isLocalhost = kchess_is_local();           // ★ V1.7.6
?>

<style>
/* ★ V1.9.5 : desktop / tablette — colonnes plus basses (vers le footer) + échiquier centré avec le même espace en haut et en bas */
@media (min-width: 768px) {
    main.game-page { flex: 1 0 auto; display: flex; flex-direction: column; padding-top: .5rem !important; padding-bottom: .75rem !important; }
    .game-page .chess-container { padding: 40px 4px !important; }
    .game-page .chess-container .chess-player-labels { position: absolute !important; top: 6px; left: 0; right: 0; }
}
@media (min-width: 992px) {
    main.game-page > .row { flex: 1 1 auto; }
}
</style>

<main class="container-fluid py-3 game-page">
    <div class="row g-3">
        <div class="col-xxl-2 col-xl-3 col-lg-3 col-md-3 col-12">
            <div class="menu-container h-100">
                <div class="card h-100 shadow-sm">
                    <div class="card-body p-2">
                        <div id="menuContent" class="d-md-block">
                            <div class="d-grid gap-2 game-actions">
                                <?php if ($isLocalhost): // ★ V1.7.6 : outils dev visibles uniquement en localhost ?>
                                <a href="js/kchess/bots/unitTests/Bot_vs_Bot.php" 
                                   target="_blank" 
                                   class="btn btn-outline-danger btn-sm d-none d-md-block shadow-sm">
                                    <i class="bi bi-speedometer2 me-1"></i> Stress Test
                                </a>

                                <a href="js/kchess/bots/unitTests/Bot_Process.php" 
                                   target="_blank" 
                                   class="btn btn-outline-info btn-sm d-none d-md-block shadow-sm">
                                    <i class="bi bi-diagram-3 me-1"></i> Process Bots
                                </a>
                                <?php endif; ?>

                                <a href="index.php" class="btn btn-primary btn-sm">
                                    <i class="bi bi-house-door me-1" aria-hidden="true"></i> <span><?php echo htmlspecialchars($translations['accueil']); ?></span>
                                </a>
                                
                                <button type="button" class="btn btn-success btn-sm new-game-btn" id="newGame">
                                    <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> <span><?php echo htmlspecialchars($translations['play_again'] ?? 'Rejouer'); ?></span>
                                </button>
                                
                                <button class="btn btn-outline-dark btn-sm flip-board-btn" id="flipBoard"
                                        title="<?php echo htmlspecialchars($translations['flip_board']); ?>"
                                        aria-label="<?php echo htmlspecialchars($translations['flip_board']); ?>">
                                    <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> <span class="flip-board-label"><?php echo htmlspecialchars($translations['flip_board']); ?></span>
                                </button>

                                <button type="button" class="btn btn-outline-dark btn-sm" id="soundToggle"
                                        title="<?php echo htmlspecialchars($translations['sound'] ?? 'Son'); ?>">
                                    <i class="bi bi-volume-up-fill me-1" aria-hidden="true"></i> <span><?php echo htmlspecialchars($translations['sound'] ?? 'Son'); ?></span>
                                </button>
                            </div>

                            <?php // ★ V1.8.5 : pièces prises (desktop / tablette, colonne de gauche) ?>
                            <div id="capturedPiecesPanel" class="captured-pieces-panel">
                                <h4 class="h6 mb-2">
                                    <i class="bi bi-archive me-1" aria-hidden="true"></i>
                                    <?php echo htmlspecialchars($translations['captured_pieces'] ?? 'Pièces prises'); ?>
                                </h4>
                                <div class="captured-row">
                                    <span class="captured-row-label">
                                        <?php echo htmlspecialchars($translations['white_player'] ?? 'Blancs'); ?>
                                        <span id="capturedAdvWhite" class="captured-adv" aria-hidden="true"></span>
                                    </span>
                                    <div id="capturedByWhite" class="captured-list" aria-label="<?php echo htmlspecialchars($translations['captured_by_white'] ?? 'Pièces noires prises par les Blancs'); ?>"></div>
                                </div>
                                <div class="captured-row">
                                    <span class="captured-row-label">
                                        <?php echo htmlspecialchars($translations['black_player'] ?? 'Noirs'); ?>
                                        <span id="capturedAdvBlack" class="captured-adv" aria-hidden="true"></span>
                                    </span>
                                    <div id="capturedByBlack" class="captured-list" aria-label="<?php echo htmlspecialchars($translations['captured_by_black'] ?? 'Pièces blanches prises par les Noirs'); ?>"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-8 col-xl-6 col-lg-6 col-md-9 col-12">
            <div class="chess-container bg-light rounded-3 p-2 h-100 position-relative">
                <div class="chess-player-labels" aria-label="<?php echo htmlspecialchars($translations['players'] ?? 'Players'); ?>">
                    <span id="topPlayerLabel" class="badge player-label">--</span>
                    <span id="bottomPlayerLabel" class="badge player-label">--</span>
                </div>
                <div class="chess-board-container mx-auto w-100 h-100 d-flex align-items-center justify-content-center">
                    <div id="chessBoard" class="chess-board"></div>
                </div>
            </div>
        </div>

        <div class="col-xxl-2 col-xl-3 col-lg-3 col-12">
            <div class="game-info-container h-100 d-flex flex-column">
                <div class="card mb-3 flex-grow-0 shadow-sm">
                    <div class="card-body p-2">
                        <div class="game-status text-center">
                            <div id="chess960Position" class="chess960-position" hidden></div>
                            <div class="game-turn-status small mb-2" id="currentPlayer" role="status" aria-live="polite" aria-atomic="true">
                                <?php echo htmlspecialchars($translations['traitAuBlancs']); ?>
                            </div>
                            <div class="chess960-actions" id="gameClockActions" hidden>
                                <button type="button" class="chess960-start-btn" id="startChess960Game">
                                    <i class="bi bi-play-fill" aria-hidden="true"></i>
                                    <?php echo htmlspecialchars($translations['start_game'] ?? 'Démarrer la partie'); ?>
                                </button>
                                <label class="chess960-time-control" title="<?php echo htmlspecialchars($translations['clock']['time_control'] ?? 'Time control'); ?>">
                                    <i class="bi bi-clock" aria-hidden="true"></i>
                                    <span class="visually-hidden"><?php echo htmlspecialchars($translations['clock']['time_control'] ?? 'Time control'); ?></span>
                                    <select id="gameTimeControl" aria-label="<?php echo htmlspecialchars($translations['clock']['time_control'] ?? 'Time control'); ?>">
                                        <option value="1:0">1 +0</option>
                                        <option value="1:2">1 +2</option>
                                        <option value="1:5">1 +5</option>
                                        <option value="1:10">1 +10</option>
                                        <option value="3:0">3 +0</option>
                                        <option value="3:2">3 +2</option>
                                        <option value="3:5">3 +5</option>
                                        <option value="3:10">3 +10</option>
                                        <option value="5:0">5 +0</option>
                                        <option value="5:5">5 +5</option>
                                        <option value="5:10">5 +10</option>
                                        <option value="5:15">5 +15</option>
                                        <option value="10:0" selected>10 +0</option>
                                        <option value="10:5">10 +5</option>
                                        <option value="10:10">10 +10</option>
                                        <option value="10:15">10 +15</option>
                                        <option value="12:0">12 +0</option>
                                        <option value="12:5">12 +5</option>
                                        <option value="12:10">12 +10</option>
                                        <option value="12:15">12 +15</option>
                                        <option value="15:0">15 +0</option>
                                        <option value="15:5">15 +5</option>
                                        <option value="15:10">15 +10</option>
                                        <option value="15:15">15 +15</option>
                                    </select>
                                </label>
                            </div>
                            <div class="row text-center small g-1">
                                <div class="col-6 border-end">
                                    <div class="fw-bold"><?php echo htmlspecialchars($translations['white_time_label']); ?></div>
                                    <div id="whiteTime" class="text-primary font-monospace fw-bold fs-5">00:00</div>
                                </div>
                                <div class="col-6">
                                    <div class="fw-bold"><?php echo htmlspecialchars($translations['black_time_label']); ?></div>
                                    <div id="blackTime" class="text-primary font-monospace fw-bold fs-5">00:00</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card flex-grow-1 shadow-sm">
                    <div class="card-header bg-warning text-dark py-2 d-flex justify-content-between align-items-center">
                        <h4 class="h6 mb-0"><i class="bi bi-clock-history me-1"></i> <?php echo htmlspecialchars($translations['moves_title']); ?></h4>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-dark p-1 px-2" id="copyPGN">PGN</button>
                            <button class="btn btn-sm btn-secondary p-1 px-2" id="copyFEN">FEN</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="moveHistory" class="move-history" style="max-height: 400px; overflow-y: auto;">
                            <div class="text-center text-muted small p-3"><?php echo htmlspecialchars($translations['no_moves_played']); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="bg-dark py-2 mt-auto">
    <div class="container text-center text-white-50">
        <small><?php echo htmlspecialchars($config['app_name'] ?? 'CharlyChess'); ?> v<?php echo htmlspecialchars($config['version'] ?? ''); ?> | &copy; LRDS - 2025 - <?php echo date('Y'); ?></small>
    </div>
</footer>

<script>
/**
 * Transfert des données JSON vers le JS
 */
window.translations = <?php echo json_encode($translations, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>; // ★ V1.8.5 flags XSS (audit L4)
window.botsConfig = <?php echo json_encode($config['bots_clock'] ?? []); ?>;
window.botsElo = <?php echo json_encode($config['bots_elo'] ?? []); ?>;

window.getTranslation = (key, def = '') => {
    return key.split('.').reduce((o, i) => (o ? o[i] : def), window.translations) || def;
};

window.updatePlayerLabels = function(isBotGame = false, botColor = null, botLevel = null) {
    const top = document.getElementById('topPlayerLabel');
    const bottom = document.getElementById('bottomPlayerLabel');
    if (!top || !bottom) return;
    const humanColor = new URLSearchParams(window.location.search).get('color') === 'black' ? 'black' : 'white';
    const resolvedBotColor = botColor === 'white' || botColor === 'black'
        ? botColor
        : humanColor === 'white' ? 'black' : 'white';

    if (isBotGame) {
        const botElo = window.botsElo ? window.botsElo[String(botLevel)] : null;
        const eloTag = botElo ? ` <span class="player-elo">~ ${botElo} Elo</span>` : '';
        top.innerHTML = `<i class="bi bi-cpu me-1"></i> ${window.getTranslation('bot_level_label', 'Bot Level')} ${botLevel || 1}${eloTag}`;
        bottom.innerHTML = `<i class="bi bi-person me-1"></i> ${window.getTranslation('human_player', 'Human')}`;
    } else {
        top.innerHTML = `<i class="bi bi-person me-1"></i> ${window.getTranslation('black_player', 'Black')}`;
        bottom.innerHTML = `<i class="bi bi-person me-1"></i> ${window.getTranslation('white_player', 'White')}`;
    }
    top.className = `badge player-label player-label-${isBotGame ? resolvedBotColor : 'black'}`;
    bottom.className = `badge player-label player-label-${isBotGame ? humanColor : 'white'}`;
};

window.initTimeDisplay = (botLevel = null) => {
    let timeStr = "10:00"; 
    const levelMinutes = Number(botLevel);
    if (Number.isInteger(levelMinutes) && levelMinutes > 0) {
        timeStr = `${String(levelMinutes).padStart(2, '0')}:00`;
    }
    const wEl = document.getElementById('whiteTime');
    const bEl = document.getElementById('blackTime');
    if (wEl) wEl.textContent = timeStr;
    if (bEl) bEl.textContent = timeStr;
};

document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const mode = params.get('mode');
    const level = params.get('level');
    const color = params.get('color') || 'white';

    if (mode === 'bot') {
        const botColor = (color === 'white') ? 'black' : 'white';
        window.updatePlayerLabels(true, botColor, level);
        window.initTimeDisplay(level);

    } else {
        window.updatePlayerLabels(false);
    }

    document.querySelectorAll('.flip-board-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (window.chessGame?.flipBoard) window.chessGame.flipBoard();
        });
    });
});
</script>
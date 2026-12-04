<?php
// content_mobile.php - Layout optimisé avec support JSON complet
require_once __DIR__ . '/config-loader.php';
$config = loadGameConfig();

// Récupération des traductions
$lang = $config['current_lang'];
$translations = $config['lang'][$lang];
?>

<main class="container-fluid py-2 py-md-3 game-page">
    <div class="row g-2 g-md-3">
        <div class="col-md-4 col-lg-3 col-xxl-2">
            <div class="card shadow-sm mb-2 mb-md-0 border-0">
                <div class="card-body p-2">
                    <div class="d-grid gap-2 game-actions">
                        <a href="index.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-house-door me-1" aria-hidden="true"></i> <span><?php echo htmlspecialchars($translations['accueil']); ?></span>
                        </a>

                        <button type="button" class="btn btn-success btn-sm new-game-btn" id="newGame" 
                                title="<?php echo htmlspecialchars($translations['play_again'] ?? 'Rejouer'); ?>">
                            <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> <span><?php echo htmlspecialchars($translations['play_again'] ?? 'Rejouer'); ?></span>
                        </button>

                        <button type="button" class="btn btn-outline-dark btn-sm flip-board-btn" id="flipBoardMobile"
                                title="<?php echo htmlspecialchars($translations['flip_board']); ?>"
                                aria-label="<?php echo htmlspecialchars($translations['flip_board']); ?>">
                            <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> <span class="flip-board-label"><?php echo htmlspecialchars($translations['flip_board']); ?></span>
                        </button>

                        <button type="button" class="btn btn-outline-dark btn-sm" id="soundToggle"
                                title="<?php echo htmlspecialchars($translations['sound'] ?? 'Son'); ?>">
                            <i class="bi bi-volume-up-fill me-1" aria-hidden="true"></i> <span><?php echo htmlspecialchars($translations['sound'] ?? 'Son'); ?></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8 col-lg-6 col-xxl-8">
            <div class="chess-container bg-light rounded-3 p-1 p-md-2 position-relative shadow-sm border">
                <div class="chess-player-labels" aria-label="<?php echo htmlspecialchars($translations['players'] ?? 'Players'); ?>">
                    <span id="topPlayerLabel" class="badge player-label"></span>
                    <span id="bottomPlayerLabel" class="badge player-label"></span>
                </div>
                
                <div class="chess-board-container mx-auto d-flex align-items-center justify-content-center">
                    <div id="chessBoard" class="chess-board"></div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-3 col-xxl-2">
            <div class="card mb-2 border-primary shadow-sm">
                <div class="card-body p-2 text-center">
                    <div id="chess960Position" class="chess960-position" hidden></div>
                    <div id="currentPlayer" class="game-turn-status small fw-bold p-1 rounded bg-light border" role="status" aria-live="polite" aria-atomic="true">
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
                    <div class="row g-0 small font-monospace">
                        <div class="col-6 border-end">
                            <div class="text-muted" style="font-size:0.7rem"><?php echo htmlspecialchars($translations['white_time_label']); ?></div>
                            <div id="whiteTime" class="fw-bold fs-6 text-primary">00:00</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted" style="font-size:0.7rem"><?php echo htmlspecialchars($translations['black_time_label']); ?></div>
                            <div id="blackTime" class="fw-bold fs-6 text-danger">00:00</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- V1.9.1 : pièces prises (mobile) — mêmes IDs que le panneau desktop, alimenté par captured-pieces.js -->
            <div class="card shadow-sm captured-strip-card">
                <div class="card-body p-2">
                    <div class="captured-strip" role="group"
                         aria-label="<?php echo htmlspecialchars($translations['captured_title'] ?? 'Pièces prises'); ?>">
                        <div class="captured-strip-side">
                            <span class="captured-strip-label"
                                  title="<?php echo htmlspecialchars($translations['captured_by_white'] ?? 'Pièces noires prises par les Blancs'); ?>">♔</span>
                            <div id="capturedByWhite" class="captured-list"
                                 aria-label="<?php echo htmlspecialchars($translations['captured_by_white'] ?? 'Pièces noires prises par les Blancs'); ?>"></div>
                            <span id="capturedAdvWhite" class="captured-adv" aria-hidden="true"></span>
                        </div>
                        <div class="captured-strip-sep" aria-hidden="true"></div>
                        <div class="captured-strip-side">
                            <span id="capturedAdvBlack" class="captured-adv" aria-hidden="true"></span>
                            <div id="capturedByBlack" class="captured-list"
                                 aria-label="<?php echo htmlspecialchars($translations['captured_by_black'] ?? 'Pièces blanches prises par les Noirs'); ?>"></div>
                            <span class="captured-strip-label"
                                  title="<?php echo htmlspecialchars($translations['captured_by_black'] ?? 'Pièces blanches prises par les Noirs'); ?>">♚</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark py-1 px-2 d-flex justify-content-between align-items-center">
                    <span class="small fw-bold"><i class="bi bi-clock-history"></i> <?php echo htmlspecialchars($translations['moves_title']); ?></span>
                    <div class="btn-group">
                        <button class="btn btn-dark btn-xs py-0 px-1" style="font-size:0.7rem" id="copyPGN">PGN</button>
                        <button class="btn btn-secondary btn-xs py-0 px-1" style="font-size:0.7rem" id="copyFEN">FEN</button>
                    </div>
                </div>
                <div id="moveHistory" class="card-body p-0 move-history" style="height: 180px; overflow-y: auto;">
                    <div class="text-center text-muted small p-3">
                        <?php echo htmlspecialchars($translations['no_moves_played']); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="bg-dark py-3 mt-auto">
    <div class="container text-center text-md-start">
        <div class="row align-items-center">
            <div class="col-md-6 text-white-50 small">
                <?php echo htmlspecialchars($config['app_name'] ?? 'CharlyChess'); ?> v<?php echo htmlspecialchars($config['version'] ?? ''); ?>
            </div>
            <div class="col-md-6 text-md-end text-white-50 small">
                <?php echo $translations['footer_copyright']; ?><?php echo date('Y'); ?>
            </div>
        </div>
    </div>
</footer>

<script>
window.translations = <?php echo json_encode($translations, JSON_UNESCAPED_UNICODE); ?>;
window.botsElo = <?php echo json_encode($config['bots_elo'] ?? []); ?>;
window.getTranslation = (key, def = '') => window.translations[key] || def;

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

window.updateGameStatus = function(currentPlayer) {
    const el = document.getElementById('currentPlayer');
    if (el) {
        el.textContent = window.getTranslation(currentPlayer === 'white' ? 'traitAuBlancs' : 'traitAuxNoirs');
    }
};

window.updateTimeDisplay = function(w, b) {
    const f = (s) => `${Math.floor(s/60).toString().padStart(2,'0')}:${(s%60).toString().padStart(2,'0')}`;
    if (document.getElementById('whiteTime')) document.getElementById('whiteTime').textContent = f(w);
    if (document.getElementById('blackTime')) document.getElementById('blackTime').textContent = f(b);
};

document.addEventListener('DOMContentLoaded', function() {
    // RESTAURATION DU BOUTON FLIP BOARD
    document.querySelectorAll('.flip-board-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            if (window.chessGame && typeof window.chessGame.flipBoard === 'function') {
                window.chessGame.flipBoard();
            }
        });
    });

    // Paramètres URL
    const params = new URLSearchParams(window.location.search);
    if (params.get('mode') === 'bot') {
        const bCol = (params.get('color') === 'white') ? 'black' : 'white';
        window.updatePlayerLabels(true, bCol, params.get('level'));
    } else {
        window.updatePlayerLabels(false);
    }

    const engineCheck = setInterval(() => {
        if (window.chessGame?.getBotStatus) {
            const s = window.chessGame.getBotStatus();
            if (s.active) window.updatePlayerLabels(true, s.color, s.level);
            clearInterval(engineCheck);
        }
    }, 200);
    setTimeout(() => clearInterval(engineCheck), 5000);
});
</script>

<style>
.chess-board-container { width: 100%; max-width: 500px; aspect-ratio: 1 / 1; }
.move-history { font-family: monospace; font-size: 0.8rem; }
.btn-xs { padding: 1px 5px; font-size: 0.75rem; }
@media (max-width: 767px) {
    .badge { font-size: 0.7rem !important; }
}
</style>
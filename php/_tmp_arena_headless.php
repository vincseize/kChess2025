<?php
/**
 * _tmp_arena_headless.php — Harnais de stress test headless (LOCAL UNIQUEMENT, jamais uploadé ni commité)
 * Rejoue exactement la boucle de js/kchess/bots/unitTests/js/stress-test-bot.js,
 * sans UI, résultats écrits dans <pre id="results">.
 * Params : w (level blancs), b (level noirs), n (nb parties, def 200), m (coups max, def 200),
 *          ov=niveau:clé:valeur,... (ex. ov=5:noise:200,3:replyLimit:4)
 */
require_once __DIR__ . '/config-loader.php';
$version = getVersion();
$w = isset($_GET['w']) ? (int)$_GET['w'] : 2;
$b = isset($_GET['b']) ? (int)$_GET['b'] : 3;
$n = isset($_GET['n']) ? (int)$_GET['n'] : 200;
$m = isset($_GET['m']) ? (int)$_GET['m'] : 200;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>ARENA_HEADLESS</title>
</head>
<body>
<div id="sandbox-ui" style="display: none;">
    <div id="chessBoard"></div>
</div>
<pre id="results">PENDING</pre>

<script>
    window.PIECE_IMAGE_PATH = '/kChess2025/php/img/chesspieces/wikipedia/';
    window.appConfig = { piece_path: window.PIECE_IMAGE_PATH, debug: { console_log: false } };
    window.__loadErrors = [];
    window.onerror = function (msg, src) { window.__loadErrors.push(msg + ' @ ' + src); };
</script>

<?php
ob_start();
include __DIR__ . '/engine-scripts.php';
$engineScripts = ob_get_clean();
echo str_replace('src="js/', 'src="js/', $engineScripts);
?>

<script src="js/kchess/bots/game_fonctions.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/game_ouverture.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/BoardAnalyzer.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/BotCore.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/LadderBot.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Evaluator.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/SearchEngine.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_1.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_2.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_3.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_4.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_5.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_6.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_7.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_8.js?v=<?php echo $version; ?>"></script>
<script src="js/kchess/bots/Level_16.js?v=<?php echo $version; ?>"></script>

<script>
(function () {
    const W = <?php echo $w; ?>, B = <?php echo $b; ?>;
    const N = <?php echo $n; ?>, MAX_COUPS = <?php echo $m; ?>;

    // Overrides de config candidats : ov=5:noise:250,3:replyLimit:4
    const OV = {};
    <?php if (!empty($_GET['ov'])): ?>
    String(<?php echo json_encode($_GET['ov']); ?>).split(',').forEach(part => {
        const [lvl, key, val] = part.split(':');
        if (!lvl || !key) return;
        const num = Number(val);
        (OV[lvl] = OV[lvl] || {})[key] = val === 'true' ? true : val === 'false' ? false : (Number.isNaN(num) ? val : num);
    });
    <?php endif; ?>
    Object.entries(OV).forEach(([lvl, patch]) => {
        const Cls = window['Level_' + lvl];
        if (!Cls) return;
        window['Level_' + lvl] = class extends Cls {
            constructor() { super(); Object.assign(this.cfg || this, patch); }
        };
    });

    function getAvailableMoves(game, color) {
        const normalMoves = [], prioritaryMoves = [];
        for (let r = 0; r < 8; r++) {
            for (let c = 0; c < 8; c++) {
                const p = game.board.getPiece(r, c);
                if (p && p.color === color) {
                    game.moveValidator.getPossibleMoves(p, r, c).forEach(m => {
                        const target = game.board.getPiece(m.row, m.col);
                        const isPromo = (p.type === 'pawn' && (m.row === 0 || m.row === 7));
                        const moveObj = { fromRow: r, fromCol: c, toRow: m.row, toCol: m.col };
                        if (target || isPromo) prioritaryMoves.push(moveObj);
                        else normalMoves.push(moveObj);
                    });
                }
            }
        }
        return prioritaryMoves.length > 0 ? prioritaryMoves : normalMoves;
    }

    async function executeMove(game, move, color) {
        const engine = game.core || game;
        try {
            if (game.moveHandler) { game.moveHandler.isPromoting = false; game.moveHandler.selectedPiece = null; }
            if (game.clearSelection) game.clearSelection();
            if (engine.moveHandler) {
                engine.moveHandler.isPromoting = false;
                engine.moveHandler.selectedPiece = null;
            }
            if (engine.promotionManager) {
                engine.promotionManager.showPromotionModal = (row, col, pieceColor, callback) => {
                    engine.promotionManager.handleChoice('queen', row, col, callback);
                };
            }
            if (engine.moveExecutor && !engine.moveExecutor._isPatched) {
                engine.moveExecutor.handlePromotion = function (toRow, toCol, selectedPiece, move, fromSquare, toSquare, isCapture) {
                    this.finalizePromotion(toRow, toCol, 'queen', move, selectedPiece, isCapture);
                };
                engine.moveExecutor._isPatched = true;
            }
            engine.handleSquareClick(move.fromRow, move.fromCol, true);
            engine.handleSquareClick(move.toRow, move.toCol, true);
            let wait = 0;
            while (game.gameState.currentPlayer === color && game.gameState.gameActive && wait < 20) {
                await new Promise(r => setTimeout(r, 2));
                wait++;
            }
            return (game.gameState.currentPlayer !== color);
        } catch (e) { return false; }
    }

    function disableTimer(game) {
        if (typeof ChessTimerManager !== 'undefined') ChessTimerManager.globallyDisabled = true;
        if (typeof ChessModalManager !== 'undefined' && ChessModalManager.prototype) {
            ChessModalManager.prototype.showTimeLoss = function () {};
        }
        const engine = game.core || game;
        if (engine.ui?.modalManager) engine.ui.modalManager.showTimeLoss = () => {};
        if (game.ui?.modalManager) game.ui.modalManager.showTimeLoss = () => {};
        const timerMgr = engine.ui?.timerManager || game.ui?.timerManager;
        if (!timerMgr) return;
        if (typeof timerMgr.disable === 'function') timerMgr.disable();
        else { timerMgr.enabled = false; if (typeof timerMgr.stopTimer === 'function') timerMgr.stopTimer(); }
    }

    async function simulateGame() {
        const game = new ChessGame();
        game.gameState.gameActive = true;
        const engine = game.core || game;
        if (engine.botManager) engine.botManager.isActive = false;
        disableTimer(game);

        const whiteAI = new window['Level_' + W]();
        const blackAI = new window['Level_' + B]();
        let coups = 0;

        while (coups < MAX_COUPS && game.gameState.gameActive) {
            const color = game.gameState.currentPlayer;
            const ai = (color === 'white' || color === 'w') ? whiteAI : blackAI;
            window.chessGame = game;
            const move = await ai.getMove();
            const avail = getAvailableMoves(game, color);

            if (!move || move.error || !Number.isInteger(move.fromRow) || !Number.isInteger(move.fromCol)
                || !Number.isInteger(move.toRow) || !Number.isInteger(move.toCol)) {
                if (avail.length === 0) break;
                throw new Error(ai.name + ' pas de coup');
            }
            const piece = game.board.getPiece(move.fromRow, move.fromCol);
            const legal = piece?.color === color
                && game.moveValidator.getPossibleMoves(piece, move.fromRow, move.fromCol)
                    .some(c => c.row === move.toRow && c.col === move.toCol);
            if (!legal) throw new Error(ai.name + ' coup illegal');
            if (!await executeMove(game, move, color)) throw new Error(ai.name + ' echec execution');
            coups++;
        }

        const gs = game.gameState;
        const side = gs.currentPlayer;
        const legalMoves = getAvailableMoves(game, side);
        const inCheck = game.moveValidator.isKingInCheck(side);
        if (legalMoves.length === 0 && inCheck) return side === 'white' ? 'black' : 'white';
        if (legalMoves.length === 0) return 'stalemate';
        if (coups >= MAX_COUPS) return 'limit';
        if (!gs.gameActive) return 'draw';
        throw new Error('fin indeterminee');
    }

    function publish(partial) {
        document.getElementById('results').textContent = JSON.stringify(partial);
    }

    (async function () {
        if (typeof ChessGame === 'undefined') {
            document.getElementById('results').textContent = JSON.stringify({ fatal: 'ChessGame undefined', loadErrors: window.__loadErrors, hasLevel2: typeof window.Level_2, hasLadder: typeof window.LadderBot });
            document.title = 'ARENA_DONE';
            return;
        }
        const stats = { w: W, b: B, n: N, ov: <?php echo json_encode($_GET['ov'] ?? ''); ?>, wWins: 0, bWins: 0, draws: 0, stalemates: 0, limits: 0, errors: 0, games: 0, totalMoves: 0, ms: 0 };
        const t0 = performance.now();
        for (let i = 1; i <= N; i++) {
            try {
                const r = await simulateGame();
                if (r === 'white') stats.wWins++;
                else if (r === 'black') stats.bWins++;
                else if (r === 'stalemate') { stats.stalemates++; stats.draws++; }
                else if (r === 'limit') { stats.limits++; stats.draws++; }
                else stats.draws++;
            } catch (e) { stats.errors++; stats.lastError = e.message; }
            stats.games = i;
            stats.ms = Math.round(performance.now() - t0);
            if (i % 10 === 0 || i === N) publish(stats);
        }
        publish(stats);
        document.title = 'ARENA_DONE';
    })();
})();
</script>
</body>
</html>

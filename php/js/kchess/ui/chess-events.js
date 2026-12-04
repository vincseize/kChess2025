/**
 * ui/chess-events.js - Version 1.4.0
 * Système unifié : Gestion UI + Contrôleur de Bot Automatique
 */
class ChessEventsManager {
    static VERSION = '1.4.0';
    static consoleLog = true;

    // ============================================
    // 1. SYSTÈME DE LOGS
    // ============================================
    static log(message, type = 'info', data = null) {
        if (!this.consoleLog && (type === 'info' || type === 'config')) return;
        const timestamp = new Date().toLocaleTimeString();
        const icons = { info: '🔍', success: '✅', warn: '⚠️', error: '❌', config: '⚙️', action: '⚡' };
        console.log(`${icons[type] || '⚪'} [ChessEvents ${timestamp}] ${message}`);
        if (data && this.consoleLog) console.dir(data);
    }

    // ============================================
    // 2. CONFIGURATION & INITIALISATION
    // ============================================
    static init() {
        this.loadConfig();
        this.log(`Initialisé - v${this.VERSION}`, 'success');
    }

    static loadConfig() {
        try {
            const config = window.appConfig?.debug || window.appConfig?.chess_engine;
            if (config?.console_log !== undefined) {
                this.consoleLog = String(config.console_log).toLowerCase() !== "false";
            }
        } catch (e) { return false; }
    }

    static getTranslations() {
        try {
            const cfg = window.appConfig;
            const langCode = cfg?.current_lang || localStorage.getItem('charlychess_lang') || 'fr';
            return cfg?.lang?.[langCode] || cfg?.lang?.['fr'] || {};
        } catch (e) { return {}; }
    }

    // ============================================
    // 3. MISE À JOUR DE L'INTERFACE (Labels)
    // ============================================
    static updatePlayerLabels() {
        const topLabel = document.getElementById('topPlayerLabel');
        const bottomLabel = document.getElementById('bottomPlayerLabel');
        if (!topLabel || !bottomLabel) return;

        try {
            const t = this.getTranslations();
            const urlParams = new URLSearchParams(window.location.search);
            const isBotMode = urlParams.get('mode') === 'bot';
            const levelFromUrl = urlParams.get('level') || 1;
            const humanColor = urlParams.get('color') === 'black' ? 'black' : 'white';
            const botColor = humanColor === 'white' ? 'black' : 'white';

            const labels = { white: t.white || 'Blancs', black: t.black || 'Noirs' };
            const humanLabel = t.human_player || 'Humain';
            const botElo = isBotMode && window.botsElo ? window.botsElo[String(levelFromUrl)] : null;
            const eloTag = botElo ? ` <span class="player-elo">~ ${botElo} Elo</span>` : '';
            const botLabel = `${t.bot_level_label || 'Bot Level'} ${levelFromUrl}${eloTag}`;
            topLabel.innerHTML = `<i class="bi ${isBotMode ? 'bi-cpu' : 'bi-person'} me-1"></i> ${isBotMode ? botLabel : labels.black}`;
            bottomLabel.innerHTML = `<i class="bi bi-person me-1"></i> ${isBotMode ? humanLabel : labels.white}`;
            topLabel.className = `badge player-label player-label-${isBotMode ? botColor : 'black'}`;
            bottomLabel.className = `badge player-label player-label-${isBotMode ? humanColor : 'white'}`;
        } catch (error) {
            this.log(`Erreur labels: ${error.message}`, 'error');
        }
    }
}

// ============================================
// 4. LE "CERVEAU" : CONTRÔLEUR DU BOT
// ============================================
/**
 * Cette fonction surveille le changement de tour et fait jouer le bot.
 */
/**
 * Cette fonction surveille le changement de tour et fait jouer le bot.
 * Version évolutive : Gère dynamiquement les niveaux (Level_1, Level_2, Level_3, etc.)
 */

async function handleBotTurn() {
    const game = window.chessGame?.core || window.chessGame;
    if (!game || !game.gameState || !game.gameState.gameActive) return;

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('mode') !== 'bot') return;

    const playerColor = urlParams.get('color') || 'white';
    const botColor = (playerColor === 'white') ? 'black' : 'white';
    const currentTurn = game.gameState.currentPlayer;

    // Si c'est au tour du bot
    if (currentTurn === botColor) {
        ChessEventsManager.log(`Tour du Bot détecté (${botColor})`, 'info');

        const level = urlParams.get('level') || '1';
        let botInstance = null;

        // --- SÉLECTION DYNAMIQUE DU BOT ---
        const className = `Level_${level}`;
        if (typeof window[className] !== 'undefined') {
            botInstance = new window[className]();
            ChessEventsManager.log(`Instanciation de ${className}`, 'success');
        } 
        else {
            ChessEventsManager.log(`${className} non trouvé, recherche d'une alternative...`, 'warn');
            const availableLevels = [3, 2, 1];
            for (const l of availableLevels) {
                if (typeof window[`Level_${l}`] !== 'undefined') {
                    botInstance = new window[`Level_${l}`]();
                    ChessEventsManager.log(`Repli sur Level_${l}`, 'info');
                    break;
                }
            }
        }

        if (!botInstance) {
            ChessEventsManager.log("❌ Erreur critique : Aucun moteur de Bot chargé.", "error");
            return;
        }

        // Délai de réflexion "humain"
        await new Promise(r => setTimeout(r, 800));

        try {
            const move = botInstance.getMove ? await botInstance.getMove() : await botInstance.makeMove(game);

            if (move && !move.error) {
                // --- MISE À JOUR ICI : LOG PRÉCIS ---
                // On utilise les coordonnées si la notation n'est pas encore prête
                const logMove = move.notation || `[${move.fromRow},${move.fromCol}] -> [${move.toRow},${move.toCol}]`;
                ChessEventsManager.log(`Bot joue : ${logMove}`, 'success');
                
                // EXECUTION DES CLICS SIMULÉS (avec vérification + retry :
                // si un clic est avalé, le bot doit rejouer au lieu de figer la partie)
                // 1. Sélection de la pièce
                game.handleSquareClick(move.fromRow, move.fromCol, true);

                // 2. Clic sur la destination, puis contrôle du changement de tour
                let botRetries = 0;
                const playBotDestination = () => {
                    game.handleSquareClick(move.toRow, move.toCol, true);
                    const gs = game.gameState;
                    if (gs?.gameActive && gs.currentPlayer === botColor && botRetries < 2) {
                        botRetries++;
                        ChessEventsManager.log(`Coup du bot non appliqué, nouvelle tentative (${botRetries}/2)`, 'warn');
                        game.handleSquareClick(move.fromRow, move.fromCol, true);
                        setTimeout(playBotDestination, 250);
                    }
                };
                setTimeout(playBotDestination, 250);
            }
        } catch (error) {
            ChessEventsManager.log(`Erreur pendant le calcul du bot: ${error.message}`, 'error');
        }
    }
}

// ============================================
// 5. INITIALISATION & ÉVÉNEMENTS GLOBAUX
// ============================================

document.addEventListener('DOMContentLoaded', () => {
    ChessEventsManager.init();

    const modalPrototype = window.ChessModalManager?.prototype;
    if (modalPrototype && !modalPrototype.botTrainingProgressHooked) {
        const originalShowGameOver = modalPrototype.showGameOver;
        const originalShowTimeLoss = modalPrototype.showTimeLoss;
        if (typeof originalShowGameOver === 'function') {
            modalPrototype.showGameOver = function(result, reason) {
                window.BotTrainingProgress?.recordGameResult(result);
                return originalShowGameOver.call(this, result, reason);
            };
        }
        if (typeof originalShowTimeLoss === 'function') {
            modalPrototype.showTimeLoss = function(loserColor) {
                window.BotTrainingProgress?.recordTimeLoss(loserColor);
                return originalShowTimeLoss.call(this, loserColor);
            };
        }
        modalPrototype.botTrainingProgressHooked = true;
    }
    
    if (typeof ChessGame !== 'undefined' && !window.chessGame) {
        window.chessGame = new ChessGame();
    }
    window.CapturedPieces?.reset(); // ★ V1.8.5 : panneau pièces prises remis à zéro à chaque partie

    // ★ V1.7.5 : en mode bot, la partie ne démarre qu'au clic sur "Commencer"
    const bootParams = new URLSearchParams(window.location.search);
    if (bootParams.get('mode') === 'bot') {
        const bootGame = window.chessGame?.core || window.chessGame;
        if (bootGame?.gameState) {
            bootGame.gameState.gameActive = false;
            showBotStartGate();
        }
    }

    // Liaison pour mettre à jour les labels quand le moteur change d'état
    if (window.chessGame?.core) {
        // On intercepte le changement de tour
        const originalSwitch = window.chessGame.core.gameState.switchPlayer;
        if (originalSwitch) {
            window.chessGame.core.gameState.switchPlayer = function() {
                originalSwitch.apply(this, arguments);
                ChessEventsManager.updatePlayerLabels();
                handleBotTurn(); // Déclenche le bot après chaque changement de tour
            };
        }
    }

    // Setup Boutons
    const bindActions = (selector, action) => {
        document.querySelectorAll(selector).forEach(el => {
            el.addEventListener('click', (e) => { e.preventDefault(); action(); });
        });
    };

    bindActions('#newGame, .new-game-btn', () => window.showReplayColorPicker?.());

    bindActions('#flipBoard, .flip-board-btn', () => {
        const target = window.chessGame?.core || window.chessGame;
        if (target?.flipBoard) {
            target.flipBoard();
            setTimeout(() => ChessEventsManager.updatePlayerLabels(), 100);
        }
    });

    // Premier check au chargement
    setTimeout(() => {
        ChessEventsManager.updatePlayerLabels();
        handleBotTurn(); // Au cas où le bot doit commencer (si joueur = noir)
    }, 1000);
});

// ★ V1.7.5 : écran d'attente "Commencer" par-dessus l'échiquier (mode bot).
// Tant qu'il est affiché, gameActive = false : ni l'humain ni le bot ne jouent.
window.showBotStartGate = function() {
    const container = document.querySelector('.chess-container');
    if (!container || document.getElementById('botStartGate')) return;

    const t = (key, fallback) => window.getTranslation?.(key, fallback) || fallback;
    const gate = document.createElement('div');
    gate.id = 'botStartGate';
    gate.style.cssText = 'position:absolute;inset:0;z-index:5000;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.35);backdrop-filter:blur(2px);border-radius:inherit;';

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-success btn-lg shadow';
    btn.innerHTML = `<i class="bi bi-play-fill me-1" aria-hidden="true"></i>${t('start_game', 'Démarrer la partie')}`;
    btn.addEventListener('click', () => {
        gate.remove();
        const game = window.chessGame?.core || window.chessGame;
        if (game?.gameState) game.gameState.gameActive = true;
        ChessEventsManager.updatePlayerLabels();
        handleBotTurn(); // au cas où le bot est blanc
    });

    gate.appendChild(btn);
    container.appendChild(gate);
};

window.showReplayColorPicker = function() {
    document.getElementById('replayColorPicker')?.remove();

    const t = (key, fallback) => window.getTranslation?.(key, fallback) || fallback;
    const overlay = document.createElement('div');
    overlay.id = 'replayColorPicker';
    overlay.style.cssText = 'position:fixed;inset:0;z-index:20000;background:rgba(0,0,0,.65);display:flex;align-items:center;justify-content:center;padding:20px;';

    // ★ V1.7.6 : le bouton Rejouer propose uniquement la couleur choisie
    // à l'origine (random → random seul, blanc → blanc seul, noir → noir seul)
    const currentParams = new URLSearchParams(window.location.search);
    const chosenType = currentParams.get('mode') === 'bot'
        ? (currentParams.get('trainingColor') || currentParams.get('color') || 'white')
        : (currentParams.get('color') || 'white');
    const normalizedType = ['white', 'black', 'random'].includes(chosenType) ? chosenType : 'white';

    const buttons = {
        white: `<button type="button" data-replay-color="white" class="btn btn-light border" style="flex:1;padding:14px;font-weight:600">♔ ${t('white_player', 'Blancs')}</button>`,
        black: `<button type="button" data-replay-color="black" class="btn btn-dark" style="flex:1;padding:14px;font-weight:600">♚ ${t('black_player', 'Noirs')}</button>`,
        random: `<button type="button" data-replay-color="random" class="btn btn-success" style="flex:1;padding:14px;font-weight:600"><i class="bi bi-shuffle me-1" aria-hidden="true"></i>${t('random', 'Aléatoire')}</button>`
    };

    overlay.innerHTML = `
        <div role="dialog" aria-modal="true" aria-labelledby="replayColorTitle" style="width:min(100%,420px);padding:24px;border-radius:16px;background:#fff;text-align:center;box-shadow:0 16px 50px rgba(0,0,0,.35)">
            <h2 id="replayColorTitle" style="margin:0 0 20px;font-size:1.35rem">${t('select_color', 'Choisir votre couleur')}</h2>
            <div style="display:flex;gap:12px">${buttons[normalizedType]}</div>
            <button type="button" data-replay-cancel class="btn btn-outline-secondary mt-3" style="width:100%;padding:10px;font-weight:600"><i class="bi bi-x-lg me-1" aria-hidden="true"></i>${t('cancel', 'Annuler')}</button>
        </div>`;

    overlay.addEventListener('click', (event) => {
        if (event.target === overlay || event.target.closest('[data-replay-cancel]')) {
            overlay.remove();
            return;
        }

        const colorButton = event.target.closest('[data-replay-color]');
        if (!colorButton) return;

        const params = new URLSearchParams(window.location.search);
        const trainingType = colorButton.dataset.replayColor;
        // random → on tire la couleur ici (l'URL doit porter une couleur concrète)
        params.set('color', trainingType === 'random' ? (Math.random() > 0.5 ? 'white' : 'black') : trainingType);
        if (params.get('mode') === 'bot') params.set('trainingColor', trainingType);
        window.location.assign(`${window.location.pathname}?${params.toString()}`);
    });

    document.body.appendChild(overlay);
};

// Exports
window.ChessEventsManager = ChessEventsManager;
window.updatePlayerLabels = () => ChessEventsManager.updatePlayerLabels();

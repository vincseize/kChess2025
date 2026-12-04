/**
 * Level_2 - Stratégie CCMO (Captures, Centre, Mat, Ouverture) - Depth 0
 * Version 2.0.0 : v1.7.0 + mat en 1 + garde anti-pat (sinon L2 stalemate L1 dans 28 % des parties).
 */
class Level_2 {
    // Profondeur de recherche réelle (lue par newGame.php pour l'affichage)
    static SEARCH_DEPTH = 0;

    static VERSION = '2.0.0';

    constructor() {
        this.name = "Bot Level 2 (CCMO)";
        this.level = 2;
        this.pieceValues = { 'pawn': 1, 'knight': 3, 'bishop': 3, 'rook': 5, 'queen': 9, 'king': 100 };
        this.gameFonctions = GameFonctions.attach(this);
    }

    /**
     * Process du niveau, dans l'ordre d'exécution (lu par Bot_Process.php).
     * Étape 1 : les paramètres (maxCandidates, stalePieces) sont lus par le code ; les on/off sont descriptifs.
     */
    get PROCESS_CONFIG() {
        return {
            mat_en_1: true,
            captures_rentables: { maxCandidates: 3 },
            garde_pat: { stalePieces: 12 },
            centre_sur: true,
            coup_sur: true,
            repli_aleatoire: true
        };
    }

    get PIPELINE() { return Object.keys(this.PROCESS_CONFIG); }

    async getMove() {
        try {
            const game = window.chessGame?.core || window.chessGame;
            if (!game) return null;
            const color = game.gameState.currentPlayer;
            const my = color.toLowerCase().startsWith('w') ? 'white' : 'black';
            const oppColor = my === 'white' ? 'black' : 'white';
            const gf = this.gameFonctions;

            const allMoves = this._getAllLegalMoves(game, my);
            if (!allMoves || allMoves.length === 0) return null;

            // --- 0. MAT EN 1 ---
            for (const m of allMoves) {
                const after = this._simulateMove(game, m);
                if (!after) continue;
                if (this._getAllLegalMoves(after, oppColor).length !== 0) continue;
                const k = gf.findKing(after, oppColor);
                if (k && gf.isSquareAttacked(after, k.row, k.col, my)) return this._finalize(m);
            }

            // garde anti-pat (seulement quand il reste peu de pièces : coût limité)
            const pc = this.PROCESS_CONFIG;
            const few = this._countPieces(game) <= pc.garde_pat.stalePieces;
            const noPat = m => !(few && gf.isStalemateAfterMove(game, m, oppColor));

            // --- 1. CAPTURES RENTABLES ---
            const captureMoves = allMoves.filter(m => m.isCapture);
            if (captureMoves.length > 0) {
                captureMoves.sort((a, b) => this.pieceValues[b.targetPiece.type] - this.pieceValues[a.targetPiece.type]);
                for (let i = 0; i < Math.min(captureMoves.length, pc.captures_rentables.maxCandidates); i++) {
                    const m = captureMoves[i];
                    const isAttacked = this._isSquareAttacked(game, m.toRow, m.toCol, oppColor);
                    if ((!isAttacked || this.pieceValues[m.targetPiece.type] >= this.pieceValues[m.piece.type]) && noPat(m)) {
                        return this._finalize(m);
                    }
                }
            }

            // --- 2. CENTRE SAFE & DÉVELOPPEMENT ---
            let safeMoves = allMoves.filter(m => !this._isSquareAttacked(game, m.toRow, m.toCol, oppColor)).filter(noPat);
            if (safeMoves.length > 0) {
                // anti-gaffe (optionnel) : on écarte les coups qui offrent une capture rentable à l'adversaire
                if (this.anti_gaffe === true && safeMoves.length > 1) {
                    const kept = safeMoves.filter(m => !this._isMoveHanging(game, m, my, oppColor, gf));
                    if (kept.length > 0) safeMoves = kept;
                }
                const central = safeMoves.filter(m => m.toRow >= 2 && m.toRow <= 5 && m.toCol >= 2 && m.toCol <= 5);
                const pool = central.length > 0 ? central : safeMoves;
                return this._finalize(pool[Math.floor(Math.random() * pool.length)]);
            }

            // --- 3. REPLI ---
            const rest = allMoves.filter(noPat);
            const pool = rest.length > 0 ? rest : allMoves;
            return this._finalize(pool[Math.floor(Math.random() * pool.length)]);
        } catch (e) {
            return null;
        }
    }

    /**
     * anti-gaffe : true si, après le coup m, l'adversaire dispose d'une capture
     * rentable (gain net >= 3 points de matériau). Coût : 1 simulation + parcours
     * des captures adverses, appliqué uniquement au pool de coups sûrs.
     */
    _isMoveHanging(game, m, my, oppColor, gf) {
        const after = this._simulateMove(game, m);
        if (!after) return false;
        let best = 0;
        for (const om of this._getAllLegalMoves(after, oppColor)) {
            if (!om.isCapture) continue;
            const gain = this.pieceValues[om.targetPiece.type]
                - (gf.isSquareAttacked(after, om.toRow, om.toCol, my) ? this.pieceValues[om.piece.type] : 0);
            if (gain > best) best = gain;
        }
        return best >= 3;
    }
}
window.Level_2 = Level_2;

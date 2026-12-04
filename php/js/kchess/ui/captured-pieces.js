/**
 * ui/captured-pieces.js — V1.8.5
 * Pièces prises : affichage dans la colonne de gauche (desktop / tablette).
 * Alimenté par move-executor.js (window.CapturedPieces.add) et réinitialisé
 * à chaque nouvelle partie (window.CapturedPieces.reset).
 */
(function () {
    'use strict';

    const PIECE_PATH = window.PIECE_IMAGE_PATH || 'img/chesspieces/wikipedia/';
    const ORDER = { queen: 0, rook: 1, bishop: 2, knight: 3, pawn: 4 };
    const VALUES = { queen: 9, rook: 5, bishop: 3, knight: 3, pawn: 1 };
    const LETTER = { king: 'K', queen: 'Q', rook: 'R', bishop: 'B', knight: 'N', pawn: 'P' };

    class CapturedPieces {
        constructor() {
            this.captured = { white: [], black: [] }; // white = pièces noires prises par les Blancs
            this.rendered = { white: '', black: '' };
        }

        add(piece) {
            if (!piece || !piece.color || !piece.type || piece.type === 'king') return;
            const taker = piece.color === 'white' ? 'black' : 'white';
            this.captured[taker].push(piece.type);
            this.render();
        }

        reset() {
            this.captured.white = [];
            this.captured.black = [];
            this.render();
        }

        materialDiff() {
            const sum = list => list.reduce((acc, t) => acc + (VALUES[t] || 0), 0);
            return sum(this.captured.white) - sum(this.captured.black);
        }

        render() {
            const panel = document.getElementById('capturedPiecesPanel');
            if (!panel) return;
            ['white', 'black'].forEach(side => {
                const list = this.captured[side].slice().sort((a, b) => (ORDER[a] ?? 9) - (ORDER[b] ?? 9));
                const colorLetter = side === 'white' ? 'b' : 'w'; // pièces prises = couleur adverse
                const html = list.map(t =>
                    `<img src="${PIECE_PATH}${colorLetter}${LETTER[t] || ''}.png"` +
                    ` alt="" class="captured-piece-img" draggable="false">`
                ).join('');
                const host = document.getElementById(side === 'white' ? 'capturedByWhite' : 'capturedByBlack');
                if (host && this.rendered[side] !== html) {
                    host.innerHTML = html;
                    this.rendered[side] = html;
                }
            });

            const diff = this.materialDiff();
            const wBadge = document.getElementById('capturedAdvWhite');
            const bBadge = document.getElementById('capturedAdvBlack');
            if (wBadge && bBadge) {
                wBadge.textContent = diff > 0 ? `+${diff}` : '';
                bBadge.textContent = diff < 0 ? `+${-diff}` : '';
            }
        }
    }

    window.CapturedPieces = new CapturedPieces();

    document.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('capturedPiecesPanel')) window.CapturedPieces.render();
    });
})();

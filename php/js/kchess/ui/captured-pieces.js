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

        // V1.9.5 : une pile par type de pièce — icônes superposées (3 max) + chiffre si plusieurs
        stackHtml(type, count, colorLetter) {
            const src = `${PIECE_PATH}${colorLetter}${LETTER[type] || ''}.png`;
            const shown = Math.min(count, 3);
            const imgs = Array.from({ length: shown }, () =>
                `<img src="${src}" alt="" class="captured-piece-img" draggable="false">`).join('');
            const num = count > 1 ? `<span class="captured-count">${count}</span>` : '';
            return `<span class="captured-stack${count > 1 ? ' is-multi' : ''}" data-type="${type}" data-count="${count}">${imgs}${num}</span>`;
        }

        render() {
            if (!document.getElementById('capturedPiecesPanel') && !document.getElementById('capturedByWhite')) return;
            ['white', 'black'].forEach(side => {
                const colorLetter = side === 'white' ? 'b' : 'w'; // pièces prises = couleur adverse
                const counts = {};
                this.captured[side].forEach(t => { counts[t] = (counts[t] || 0) + 1; });
                const html = Object.keys(counts)
                    .sort((a, b) => (ORDER[a] ?? 9) - (ORDER[b] ?? 9))
                    .map(t => this.stackHtml(t, counts[t], colorLetter))
                    .join('');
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

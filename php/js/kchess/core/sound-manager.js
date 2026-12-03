/**
 * core/sound-manager.js
 * v1.8.3 - Sons de partie : "tchok" quand une pièce bouge sur l'échiquier,
 * "tchak" plus grave sur capture. Synthèse Web Audio (aucun fichier audio).
 * Option persistée dans localStorage (clé kchess.sound), toggle #soundToggle.
 */

(function () {
    'use strict';

    const STORAGE_KEY = 'kchess.sound';

    const KchessSound = {
        ctx: null,
        enabled: true,

        init() {
            try {
                const stored = localStorage.getItem(STORAGE_KEY);
                if (stored !== null) this.enabled = stored === '1';
            } catch (e) { /* storage indisponible : valeur par défaut */ }
            // Réactiver le contexte au premier geste (politique autoplay)
            document.addEventListener('pointerdown', () => this.resume(), { once: true, capture: true });
            this.wireToggle();
        },

        resume() {
            if (!this.enabled) return;
            if (!this.ctx) {
                const AC = window.AudioContext || window.webkitAudioContext;
                if (AC) this.ctx = new AC();
            }
            if (this.ctx && this.ctx.state === 'suspended') this.ctx.resume();
        },

        setEnabled(on) {
            this.enabled = !!on;
            try { localStorage.setItem(STORAGE_KEY, this.enabled ? '1' : '0'); } catch (e) { }
            if (this.enabled) this.resume();
            this.refreshToggle();
        },

        toggle() { this.setEnabled(!this.enabled); },

        // Bouffée de bruit filtrée = contact bois "tchok"
        burst(freq, duration, gainValue) {
            if (!this.enabled || !this.ctx || this.ctx.state !== 'running') return;
            const ctx = this.ctx;
            const t0 = ctx.currentTime;

            const bufferSize = Math.max(1, Math.floor(ctx.sampleRate * duration));
            const buffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
            const data = buffer.getChannelData(0);
            for (let i = 0; i < bufferSize; i++) {
                data[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / bufferSize, 2);
            }
            const noise = ctx.createBufferSource();
            noise.buffer = buffer;

            const filter = ctx.createBiquadFilter();
            filter.type = 'bandpass';
            filter.frequency.value = freq;
            filter.Q.value = 1.2;

            const gain = ctx.createGain();
            gain.gain.setValueAtTime(gainValue, t0);
            gain.gain.exponentialRampToValueAtTime(0.0001, t0 + duration);

            noise.connect(filter).connect(gain).connect(ctx.destination);
            noise.start(t0);
            noise.stop(t0 + duration);
        },

        // Coup simple : tchok sec et clair
        move() { this.resume(); this.burst(1800, 0.06, 0.5); },

        // Capture : tchak plus grave, double impact
        capture() {
            this.resume();
            this.burst(900, 0.09, 0.7);
            setTimeout(() => this.burst(600, 0.07, 0.5), 30);
        },

        play(isCapture) { isCapture ? this.capture() : this.move(); },

        // Toggle #soundToggle présent dans les cartes d'actions de partie
        wireToggle() {
            const wire = () => {
                const btn = document.getElementById('soundToggle');
                if (!btn || btn.dataset.soundWired) return;
                btn.dataset.soundWired = '1';
                btn.addEventListener('click', () => this.toggle());
                this.refreshToggle();
            };
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', wire);
            } else {
                wire();
            }
        },

        refreshToggle() {
            const btn = document.getElementById('soundToggle');
            if (!btn) return;
            const on = this.enabled;
            btn.classList.toggle('is-on', on);
            btn.classList.toggle('is-off', !on);
            const icon = btn.querySelector('i');
            if (icon) icon.className = on ? 'bi bi-volume-up-fill me-1' : 'bi bi-volume-mute-fill me-1';
            const label = btn.querySelector('span');
            const t = (k, fb) => (window.getTranslation ? window.getTranslation(k, fb) : fb);
            const txt = t('sound', 'Son');
            if (label) label.textContent = txt + ' : ' + (on ? 'ON' : 'OFF');
            btn.title = txt + ' : ' + (on ? 'ON' : 'OFF');
        }
    };

    window.KchessSound = KchessSound;
    KchessSound.init();
})();

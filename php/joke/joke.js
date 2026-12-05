/**
 * joke/joke.js — une baleine bleue traverse l'échiquier de temps en temps (bulles + bâillement).
 * Désactiver : renommer le dossier  php/joke  en  php/_joke  (app.php ne charge rien s'il n'existe pas).
 * Tester tout de suite : ouvrir une partie avec  &whale=1  dans l'URL, ou taper  Joke.whale()  dans la console.
 */
(function () {
    'use strict';
    const CFG = {
        firstMin: 25, firstMax: 50,      // 1re apparition (secondes après le chargement)
        everyMin: 60, everyMax: 150,     // ensuite, toutes les X secondes (au hasard)
        crossSeconds: 9,                 // durée de la traversée
        widthRatio: 0.55,                // largeur de la baleine / largeur de l'échiquier
        sound: true
    };
    const BASE = (document.currentScript && document.currentScript.src)
        ? document.currentScript.src.replace(/[^/]*$/, '') : 'joke/';
    const rnd = (a, b) => a + Math.random() * (b - a);
    let svgText = null, busy = false, audio = null;

    // ── son : bâillement de baleine (synthétisé, aucun fichier audio) ──
    function soundOn() {
        if (!CFG.sound) return false;
        const t = document.getElementById('soundToggle');
        return !(t && /off/i.test(t.textContent || ''));
    }
    function ctx() {
        try {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            if (audio.state === 'suspended') audio.resume();
            return audio;
        } catch (e) { return null; }
    }
    function yawn() {
        const c = soundOn() && ctx(); if (!c) return;
        const t0 = c.currentTime + 0.05, dur = 2.6;
        const out = c.createGain();
        out.gain.setValueAtTime(0.0001, t0);
        out.gain.exponentialRampToValueAtTime(0.22, t0 + 0.5);
        out.gain.setValueAtTime(0.22, t0 + 1.4);
        out.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
        out.connect(c.destination);
        [['sine', 1, 1], ['triangle', 2, 0.35]].forEach(([type, mult, vol]) => {
            const o = c.createOscillator(), g = c.createGain();
            o.type = type; g.gain.value = vol;
            o.frequency.setValueAtTime(70 * mult, t0);                          // monte : « aaah »
            o.frequency.exponentialRampToValueAtTime(165 * mult, t0 + 0.9);
            o.frequency.exponentialRampToValueAtTime(52 * mult, t0 + dur);      // retombe : le bâillement
            const lfo = c.createOscillator(), lg = c.createGain();             // léger vibrato
            lfo.frequency.value = 5; lg.gain.value = 4 * mult;
            lfo.connect(lg); lg.connect(o.frequency);
            o.connect(g); g.connect(out);
            o.start(t0); lfo.start(t0); o.stop(t0 + dur + 0.1); lfo.stop(t0 + dur + 0.1);
        });
    }
    function blop() {
        const c = soundOn() && ctx(); if (!c) return;
        const t0 = c.currentTime, o = c.createOscillator(), g = c.createGain();
        o.type = 'sine';
        o.frequency.setValueAtTime(rnd(300, 500), t0);
        o.frequency.exponentialRampToValueAtTime(rnd(800, 1200), t0 + 0.07);
        g.gain.setValueAtTime(0.05, t0);
        g.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.09);
        o.connect(g); g.connect(c.destination);
        o.start(t0); o.stop(t0 + 0.1);
    }

    // ── baleine ──
    async function loadSvg() {
        if (svgText) return svgText;
        try {
            const r = await fetch(BASE + 'whale.svg');
            if (!r.ok) return null;
            svgText = await r.text();
        } catch (e) { return null; }
        return svgText;
    }

    async function whale() {
        const board = document.getElementById('chessBoard');
        if (busy || !board || document.hidden) return;
        const svg = await loadSvg(); if (!svg) return;
        busy = true;

        const r = board.getBoundingClientRect();
        const stage = document.createElement('div');
        stage.className = 'jw-stage';
        Object.assign(stage.style, { left: r.left + 'px', top: r.top + 'px', width: r.width + 'px', height: r.height + 'px' });

        const w = Math.round(r.width * CFG.widthRatio), h = Math.round(w * 170 / 420);
        const dir = Math.random() < 0.5 ? 1 : -1;                          // 1 = vers la droite
        const y = rnd(r.height * 0.1, r.height * 0.9 - h);
        const el = document.createElement('div');
        el.className = 'jw-whale';
        el.style.width = w + 'px';
        el.innerHTML = svg;
        if (dir < 0) el.querySelector('svg').style.transform = 'scaleX(-1)';   // tête vers la gauche
        stage.appendChild(el);
        document.body.appendChild(stage);

        const x0 = dir > 0 ? -w : r.width, x1 = dir > 0 ? r.width : -w;
        const bob = rnd(8, 18);
        const ms = CFG.crossSeconds * 1000;
        const anim = el.animate([
            { transform: `translate(${x0}px, ${y}px)` },
            { transform: `translate(${(x0 * 0.5 + x1 * 0.5)}px, ${y - bob}px)`, offset: 0.5 },
            { transform: `translate(${x1}px, ${y}px)` }
        ], { duration: ms, easing: 'ease-in-out' });

        setTimeout(yawn, ms * 0.25);

        const bubbles = setInterval(() => {                                // bulles qui partent de la bouche
            const wr = el.getBoundingClientRect(), sr = stage.getBoundingClientRect();
            const mx = wr.left - sr.left + w * (dir > 0 ? 0.93 : 0.07);
            const my = wr.top - sr.top + h * 0.6;
            const n = 1 + Math.floor(Math.random() * 2);
            for (let i = 0; i < n; i++) {
                const s = rnd(6, 18), b = document.createElement('span');
                b.className = 'jw-bubble';
                Object.assign(b.style, { width: s + 'px', height: s + 'px', left: (mx + rnd(-6, 6)) + 'px', top: my + 'px' });
                stage.appendChild(b);
                const drift = rnd(-18, 18), rise = rnd(70, 170);
                b.animate([
                    { transform: 'translate(0,0) scale(.6)', opacity: 0.9 },
                    { transform: `translate(${drift}px,${-rise}px) scale(1.1)`, opacity: 0 }
                ], { duration: rnd(1500, 2600), easing: 'ease-out' }).onfinish = () => b.remove();
                if (Math.random() < 0.35) setTimeout(blop, rnd(0, 300));
            }
        }, 260);

        anim.onfinish = () => { clearInterval(bubbles); setTimeout(() => stage.remove(), 2700); busy = false; };
    }

    function schedule(first) {
        const s = first ? rnd(CFG.firstMin, CFG.firstMax) : rnd(CFG.everyMin, CFG.everyMax);
        setTimeout(() => { whale(); schedule(false); }, s * 1000);
    }

    window.Joke = { whale, config: CFG };
    document.addEventListener('DOMContentLoaded', () => {
        if (new URLSearchParams(location.search).get('whale') === '1') setTimeout(whale, 1200);
        schedule(true);
    });
})();

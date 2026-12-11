// NQ Sudoku — fully client-side, so guests can play without an account.
(() => {
    const CLUES = { easy: 40, medium: 32, hard: 27, expert: 23 };
    const KEY = 'nq-sudoku-state';
    const $ = (s) => document.querySelector(s);
    const boardEl = $('#board');

    // ---------- generator ----------
    // seedable RNG so every player gets the same daily puzzle
    let rand = Math.random;
    const seeded = (str) => { let h = 1779033703; for (const ch of str) h = Math.imul(h ^ ch.charCodeAt(0), 3432918353); return () => { h += 0x6D2B79F5; let t = h; t = Math.imul(t ^ t >>> 15, t | 1); t ^= t + Math.imul(t ^ t >>> 7, t | 61); return ((t ^ t >>> 14) >>> 0) / 4294967296; }; };
    const today = () => new Date().toLocaleDateString('en-CA');
    const shuffle = (a) => { for (let i = a.length - 1; i > 0; i--) { const j = rand() * (i + 1) | 0; [a[i], a[j]] = [a[j], a[i]]; } return a; };
    const canPlace = (g, i, n) => {
        const r = i / 9 | 0, c = i % 9, br = r - r % 3, bc = c - c % 3;
        for (let k = 0; k < 9; k++) {
            if (g[r * 9 + k] === n || g[k * 9 + c] === n) return false;
            if (g[(br + (k / 3 | 0)) * 9 + bc + k % 3] === n) return false;
        }
        return true;
    };
    const fill = (g) => {
        const i = g.indexOf(0);
        if (i < 0) return true;
        for (const n of shuffle([1, 2, 3, 4, 5, 6, 7, 8, 9])) {
            if (canPlace(g, i, n)) { g[i] = n; if (fill(g)) return true; g[i] = 0; }
        }
        return false;
    };
    const countSolutions = (g, limit = 2) => {
        // pick the empty cell with fewest candidates for speed
        let best = -1, bestC = null;
        for (let i = 0; i < 81; i++) {
            if (g[i]) continue;
            const c = []; for (let n = 1; n <= 9; n++) if (canPlace(g, i, n)) c.push(n);
            if (!c.length) return 0;
            if (!bestC || c.length < bestC.length) { best = i; bestC = c; if (c.length === 1) break; }
        }
        if (best < 0) return 1;
        let count = 0;
        for (const n of bestC) { g[best] = n; count += countSolutions(g, limit - count); if (count >= limit) break; }
        g[best] = 0;
        return count;
    };
    const generate = (level) => {
        const solution = Array(81).fill(0); fill(solution);
        const puzzle = solution.slice();
        let filled = 81;
        for (const i of shuffle([...Array(81).keys()])) {
            if (filled <= CLUES[level]) break;
            const keep = puzzle[i]; puzzle[i] = 0;
            if (countSolutions(puzzle.slice()) !== 1) puzzle[i] = keep; else filled--;
        }
        return { puzzle, solution };
    };

    // ---------- state ----------
    let S, selected = -1, notesMode = false, paused = false, tick;
    const fresh = (level, daily = null) => {
        if (daily) rand = seeded('nq-daily-' + daily);
        const { puzzle, solution } = generate(level);
        rand = Math.random;
        return { level, daily, puzzle, solution, values: puzzle.slice(), notes: Array.from({ length: 81 }, () => []), mistakes: 0, hints: 0, seconds: 0, history: [], done: false };
    };
    // ---------- personal stats ----------
    const STATS_KEY = 'nq-sudoku-stats';
    const stats = (() => { try { return JSON.parse(localStorage.getItem(STATS_KEY)) || {}; } catch { return {}; } })();
    const saveStats = () => localStorage.setItem(STATS_KEY, JSON.stringify(stats));
    const recordWin = () => {
        const st = stats[S.level] ||= { won: 0, best: null };
        st.won++;
        let note = '';
        if (!S.hints && (st.best === null || S.seconds < st.best)) { note = st.best === null ? ' First clean solve!' : ' 🏆 New personal best!'; st.best = S.seconds; }
        if (S.daily) {
            const d = stats.daily ||= { last: null, streak: 0 };
            const y = new Date(Date.now() - 864e5).toLocaleDateString('en-CA');
            if (d.last !== S.daily) { d.streak = d.last === y ? d.streak + 1 : 1; d.last = S.daily; }
            note += ` 🔥 Daily streak: ${d.streak}.`;
        }
        S.winNote = note; saveStats();
    };
    const save = () => localStorage.setItem(KEY, JSON.stringify(S));
    const load = () => { try { return JSON.parse(localStorage.getItem(KEY)); } catch { return null; } };

    // ---------- render ----------
    const cells = [];
    for (let i = 0; i < 81; i++) {
        const d = document.createElement('button');
        d.type = 'button'; d.className = 'cell'; d.setAttribute('role', 'gridcell');
        const r = i / 9 | 0, c = i % 9;
        if (c % 3 === 2 && c < 8) d.classList.add('br');
        if (r % 3 === 2 && r < 8) d.classList.add('bb');
        if (((r / 3 | 0) + (c / 3 | 0)) % 2 === 1) d.classList.add('alt');
        d.addEventListener('animationend', () => d.classList.remove('pop', 'shake', 'flash', 'hinted'));
        d.addEventListener('click', () => { selected = i; render(); });
        boardEl.appendChild(d); cells.push(d);
    }
    const fmt = (s) => String(s / 60 | 0).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
    const render = () => {
        const sv = selected >= 0 ? S.values[selected] : 0;
        const sr = selected / 9 | 0, sc = selected % 9;
        // cells that share a row/column/box with a wrong entry of the same digit
        const clashes = new Set();
        S.values.forEach((v, i) => {
            if (!v || S.puzzle[i] || v === S.solution[i]) return;
            unitOf(i).flat().forEach(j => { if (j !== i && S.values[j] === v) clashes.add(j); });
        });
        cells.forEach((el, i) => {
            const v = S.values[i], r = i / 9 | 0, c = i % 9;
            const given = S.puzzle[i] !== 0;
            el.className = el.className.replace(/\s(given|wrong|sel|peer|same|clash)\b/g, '');
            if (given) el.classList.add('given');
            if (v && !given && v !== S.solution[i]) el.classList.add('wrong');
            if (clashes.has(i)) el.classList.add('clash');
            if (selected >= 0) {
                if (i === selected) el.classList.add('sel');
                else if (r === sr || c === sc || ((r / 3 | 0) === (sr / 3 | 0) && (c / 3 | 0) === (sc / 3 | 0))) el.classList.add('peer');
                if (sv && v === sv && i !== selected) el.classList.add('same');
            }
            if (v) el.textContent = v;
            else el.innerHTML = S.notes[i].length ? '<span class="notes">' + [1,2,3,4,5,6,7,8,9].map(n => `<i${S.notes[i].includes(n) && n === sv ? ' class="hl"' : ''}>${S.notes[i].includes(n) ? n : ''}</i>`).join('') + '</span>' : '';
            el.setAttribute('aria-label', `Row ${r + 1} column ${c + 1}: ${v || 'empty'}`);
        });
        document.querySelectorAll('.lvl').forEach(b => b.classList.toggle('active', b.dataset.level === S.level));
        document.querySelectorAll('#pad button').forEach(b => {
            const n = +b.dataset.n;
            const left = 9 - S.values.filter((v, i) => v === n && v === S.solution[i]).length;
            b.disabled = left <= 0;
            b.classList.toggle('cur', sv === n);
            b.innerHTML = `${n}<small>${left > 0 ? left : ''}</small>`;
        });
        const open = S.puzzle.filter(v => !v).length;
        const solved = S.values.filter((v, i) => !S.puzzle[i] && v === S.solution[i]).length;
        $('#progress').style.width = (open ? solved / open * 100 : 100) + '%';
        $('#mistakes').textContent = S.mistakes;
        $('#timer').textContent = fmt(S.seconds);
        $('#notes').classList.toggle('on', notesMode);
        $('#notes-state').textContent = notesMode ? 'on' : 'off';
        $('#win').hidden = !S.done;
        boardEl.classList.toggle('paused', paused && !S.done);
        $('#pause').classList.toggle('on', paused);
        $('#daily').classList.toggle('active', !!S.daily);
        const best = stats[S.level]?.best;
        $('#best').textContent = best != null ? fmt(best) : '—';
        if (S.done) $('#win-msg').textContent = `${S.daily ? 'Daily ' + S.daily + ' · ' : ''}${S.level[0].toUpperCase() + S.level.slice(1)} puzzle in ${fmt(S.seconds)} with ${S.mistakes} mistake${S.mistakes === 1 ? '' : 's'}${S.hints ? ` and ${S.hints} hint${S.hints === 1 ? '' : 's'}` : ''}.${S.winNote || ''}`;
    };

    // ---------- effects ----------
    const fx = (i, cls) => { const el = cells[i]; el.classList.remove(cls); void el.offsetWidth; el.classList.add(cls); };
    const unitOf = (i) => {
        const r = i / 9 | 0, c = i % 9, br = r - r % 3, bc = c - c % 3;
        return [
            [...Array(9).keys()].map(k => r * 9 + k),
            [...Array(9).keys()].map(k => k * 9 + c),
            [...Array(9).keys()].map(k => (br + (k / 3 | 0)) * 9 + bc + k % 3),
        ];
    };
    const celebrateUnits = (i) => {
        unitOf(i).filter(u => u.every(j => S.values[j] === S.solution[j]))
            .forEach(u => u.forEach((j, k) => setTimeout(() => fx(j, 'flash'), k * 35)));
    };
    const confetti = () => {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const box = document.createElement('div'); box.className = 'confetti';
        const colors = ['#3b82f6', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6', '#ec4899'];
        for (let k = 0; k < 120; k++) {
            const p = document.createElement('i');
            p.style.left = Math.random() * 100 + 'vw';
            p.style.background = colors[k % colors.length];
            p.style.animationDuration = 1.8 + Math.random() * 1.8 + 's';
            p.style.animationDelay = Math.random() * .6 + 's';
            box.appendChild(p);
        }
        document.body.appendChild(box);
        setTimeout(() => box.remove(), 4500);
    };

    // ---------- actions ----------
    const push = (i) => S.history.push({ i, v: S.values[i], n: S.notes[i].slice() });
    const input = (n) => {
        const i = selected;
        if (S.done || paused || i < 0 || S.puzzle[i]) return;
        if (notesMode && !S.values[i]) {
            push(i);
            S.notes[i] = S.notes[i].includes(n) ? S.notes[i].filter(x => x !== n) : [...S.notes[i], n].sort();
        } else {
            if (S.values[i] === n) return;
            push(i);
            S.values[i] = n; S.notes[i] = [];
            const ok = n === S.solution[i];
            if (!ok) S.mistakes++;
            else clearPeerNotes(i, n);
            checkWin();
            save(); render();
            if (ok) { fx(i, 'pop'); celebrateUnits(i); }
            else { fx(i, 'shake'); const m = $('#mistakes'); m.classList.remove('bump'); void m.offsetWidth; m.classList.add('bump'); }
            if (S.done) confetti();
            return;
        }
        save(); render();
    };
    const clearPeerNotes = (i, n) => {
        const r = i / 9 | 0, c = i % 9;
        for (let j = 0; j < 81; j++) {
            const rj = j / 9 | 0, cj = j % 9;
            if (rj === r || cj === c || ((rj / 3 | 0) === (r / 3 | 0) && (cj / 3 | 0) === (c / 3 | 0))) S.notes[j] = S.notes[j].filter(x => x !== n);
        }
    };
    const erase = () => {
        const i = selected;
        if (S.done || i < 0 || S.puzzle[i] || (!S.values[i] && !S.notes[i].length)) return;
        push(i); S.values[i] = 0; S.notes[i] = []; save(); render();
    };
    const undo = () => {
        if (paused) return;
        const h = S.history.pop(); if (!h || S.done) return;
        if (h.batch) { h.batch.forEach(([j, n]) => S.notes[j] = n); save(); return render(); }
        S.values[h.i] = h.v; S.notes[h.i] = h.n; selected = h.i; save(); render();
    };
    const hint = () => {
        if (S.done || paused) return;
        S.hints = (S.hints || 0) + 1;
        let i = selected >= 0 && S.values[selected] !== S.solution[selected] ? selected : -1;
        if (i < 0) { const open = [...Array(81).keys()].filter(j => S.values[j] !== S.solution[j]); i = open[Math.random() * open.length | 0]; }
        if (i === undefined) return;
        push(i); S.values[i] = S.solution[i]; S.notes[i] = []; clearPeerNotes(i, S.solution[i]);
        selected = i; checkWin(); save(); render();
        fx(i, 'hinted'); celebrateUnits(i);
        if (S.done) confetti();
    };
    const checkWin = () => { if (!S.done && S.values.every((v, i) => v === S.solution[i])) { S.done = true; S.history = []; recordWin(); } };
    const autoNotes = () => {
        if (S.done || paused) return;
        const batch = [];
        S.values.forEach((v, i) => {
            if (v) return;
            const c = [1, 2, 3, 4, 5, 6, 7, 8, 9].filter(n => !unitOf(i).flat().some(j => S.values[j] === n));
            batch.push([i, S.notes[i]]); S.notes[i] = c;
        });
        if (batch.length) { S.history.push({ batch }); save(); render(); }
    };
    const togglePause = () => { if (S.done) return; paused = !paused; render(); };
    const reveal = () => {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        cells.forEach((el, i) => el.style.setProperty('--d', ((i / 9 | 0) + i % 9) * 22));
        boardEl.classList.remove('reveal'); void boardEl.offsetWidth; boardEl.classList.add('reveal');
        setTimeout(() => boardEl.classList.remove('reveal'), 1000);
    };
    const newGame = (level = S?.level || 'easy', daily = null) => { S = fresh(level, daily); selected = -1; paused = false; save(); render(); reveal(); };

    // ---------- theme ----------
    const THEME_KEY = 'nq-sudoku-theme';
    const setTheme = (t) => {
        if (!['light', 'dark', 'paper'].includes(t)) t = 'light';
        $('#game').dataset.theme = t;
        document.body.classList.remove('theme-light', 'theme-dark', 'theme-paper');
        document.body.classList.add('theme-' + t);
        document.querySelectorAll('.sw').forEach(b => b.classList.toggle('active', b.dataset.theme === t));
        localStorage.setItem(THEME_KEY, t);
    };
    document.querySelectorAll('.sw').forEach(b => b.addEventListener('click', () => setTheme(b.dataset.theme)));
    setTheme(localStorage.getItem(THEME_KEY) || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));

    // ---------- wiring ----------
    document.querySelectorAll('.lvl').forEach(b => b.addEventListener('click', () => {
        if (b.dataset.level === S.level && !S.done) return;
        if (!S.done && S.history.length && !confirm('Start a new ' + b.dataset.level + ' game? Your current progress will be lost.')) return;
        newGame(b.dataset.level);
    }));
    document.querySelectorAll('#pad button').forEach(b => b.addEventListener('click', () => input(+b.dataset.n)));
    $('#undo').addEventListener('click', undo);
    $('#erase').addEventListener('click', erase);
    $('#hint').addEventListener('click', hint);
    $('#notes').addEventListener('click', () => { notesMode = !notesMode; render(); });
    $('#new').addEventListener('click', () => { if (S.done || !S.history.length || confirm('Start a new game?')) newGame(); });
    $('#win-new').addEventListener('click', () => newGame());
    $('#auto').addEventListener('click', autoNotes);
    $('#pause').addEventListener('click', togglePause);
    boardEl.addEventListener('click', () => { if (paused) togglePause(); });
    $('#daily').addEventListener('click', () => {
        if (S.daily === today() && !S.done) return;
        if (!S.done && S.history.length && !confirm("Start today's daily puzzle? Your current progress will be lost.")) return;
        newGame('medium', today());
    });
    document.addEventListener('keydown', (e) => {
        if (e.target.closest('input,textarea')) return;
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') { e.preventDefault(); return undo(); }
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (/^[1-9]$/.test(e.key)) return input(+e.key);
        if (['Backspace', 'Delete', '0'].includes(e.key)) return erase();
        if (e.key.toLowerCase() === 'p' || e.key === ' ') { e.preventDefault(); return togglePause(); }
        if (e.key.toLowerCase() === 'n') { notesMode = !notesMode; return render(); }
        const mv = { ArrowUp: -9, ArrowDown: 9, ArrowLeft: -1, ArrowRight: 1 }[e.key];
        if (mv) {
            e.preventDefault();
            if (selected < 0) selected = 0;
            else if (mv === 1 && selected % 9 !== 8 || mv === -1 && selected % 9 !== 0 || Math.abs(mv) === 9 && selected + mv >= 0 && selected + mv < 81) selected += mv;
            render(); cells[selected].focus();
        }
    });
    tick = setInterval(() => { if (!S.done && !paused && !document.hidden) { S.seconds++; $('#timer').textContent = fmt(S.seconds); if (S.seconds % 5 === 0) save(); } }, 1000);

    const saved = load();
    if (new URLSearchParams(location.search).has('daily') && !(saved?.daily === today())) newGame('medium', today());
    else if (new URLSearchParams(location.search).get('level') in CLUES) newGame(new URLSearchParams(location.search).get('level'));
    else if (saved && saved.solution && !saved.done) { S = saved; render(); reveal(); } else newGame(saved?.level || 'easy');
})();

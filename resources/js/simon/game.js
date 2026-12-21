import wasmUrl from '../../wasm/simon.wasm?url';

const SIZE = 360;
const REQUIRED = ['memory', 'init', 'frame_ptr', 'tick', 'pointer_down', 'key_down', 'start', 'score', 'phase'];
const BEST_KEY = 'simon-best';
const GAME_OVER = 3;

const MESSAGES = [
    '按中央圓形或 Enter 開始。',
    '記住順序⋯',
    '輪到你了。',
];

function readBest() {
    try {
        return Number.parseInt(localStorage.getItem(BEST_KEY) ?? '0', 10) || 0;
    } catch {
        return 0;
    }
}

function writeBest(value) {
    try {
        localStorage.setItem(BEST_KEY, String(value));
    } catch {
        // Private windows and blocked storage just forget the best score.
    }
}

async function load() {
    if (typeof WebAssembly === 'undefined') {
        throw new Error('WebAssembly is not supported');
    }

    const response = await fetch(wasmUrl);
    if (!response.ok) {
        throw new Error(`Could not load ${wasmUrl}`);
    }

    const { instance } = await WebAssembly.instantiate(await response.arrayBuffer(), {});
    const missing = REQUIRED.filter((name) => !(name in instance.exports));
    if (missing.length > 0) {
        throw new Error(`simon.wasm is missing exports: ${missing.join(', ')}`);
    }

    return instance.exports;
}

function showFallback(canvas) {
    canvas.hidden = true;
    document.querySelector('[data-simon-fallback]')?.removeAttribute('hidden');
    const status = document.querySelector('[data-simon-status]');
    if (status) {
        status.textContent = '';
    }
}

export async function startSimon(canvas) {
    const statusEl = document.querySelector('[data-simon-status]');
    const scoreEl = document.querySelector('[data-simon-score]');
    const bestEl = document.querySelector('[data-simon-best]');

    let game;
    try {
        game = await load();
    } catch {
        showFallback(canvas);
        return;
    }

    const context = canvas.getContext('2d');
    let best = readBest();
    let shownPhase = -1;
    let shownScore = -1;
    let last = performance.now();

    bestEl.textContent = String(best);
    game.init((Math.random() * 2 ** 32) >>> 0);

    const sync = () => {
        const phase = game.phase();
        const score = game.score();
        if (phase === shownPhase && score === shownScore) {
            return;
        }

        if (phase === GAME_OVER && score > best) {
            best = score;
            writeBest(best);
            bestEl.textContent = String(best);
        }

        statusEl.textContent = phase === GAME_OVER ? `遊戲結束，得分 ${score}。按中央圓形或 Enter 再玩一次。` : MESSAGES[phase];
        scoreEl.textContent = String(score);
        shownPhase = phase;
        shownScore = score;
    };

    const frame = (now) => {
        // A background tab pauses requestAnimationFrame; never hand wasm a huge step.
        game.tick(Math.max(0, Math.min(Math.round(now - last), 100)));
        last = now;

        // The view is rebuilt every frame because wasm memory can grow and detach old buffers.
        const pixels = new Uint8ClampedArray(game.memory.buffer, game.frame_ptr(), SIZE * SIZE * 4);
        context.putImageData(new ImageData(pixels, SIZE, SIZE), 0, 0);
        sync();

        requestAnimationFrame(frame);
    };

    canvas.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        const rect = canvas.getBoundingClientRect();
        game.pointer_down(
            Math.floor(((event.clientX - rect.left) * SIZE) / rect.width),
            Math.floor(((event.clientY - rect.top) * SIZE) / rect.height),
        );
    });

    window.addEventListener('keydown', (event) => {
        // A held key repeats; one physical press must count as one press.
        if (event.repeat || event.ctrlKey || event.metaKey || event.altKey || event.target.closest?.('input, textarea, select')) {
            return;
        }

        const focused = document.activeElement;
        if (['1', '2', '3', '4'].includes(event.key)) {
            game.key_down(Number(event.key) - 1);
        } else if (event.key === 'Enter' && (focused === canvas || focused === document.body)) {
            // The status text promises Enter, so it must work on a freshly loaded page too.
            event.preventDefault();
            game.start();
        } else if (event.key === ' ' && focused === canvas) {
            // Space still scrolls the page unless the canvas has focus.
            event.preventDefault();
            game.start();
        }
    });

    requestAnimationFrame(frame);
}

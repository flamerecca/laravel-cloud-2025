import wasmUrl from '../../wasm/boids.wasm?url';

const WIDTH = 640;
const HEIGHT = 400;
const REQUIRED = ['memory', 'init', 'frame_ptr', 'tick', 'pointer', 'set_count', 'count', 'set_weights', 'set_paused', 'paused'];
const MAX_STEP_MS = 50;
const STATS_INTERVAL_MS = 500;
const ATTRACT = 1;
const REPEL = 2;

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
        throw new Error(`boids.wasm is missing exports: ${missing.join(', ')}`);
    }

    return instance.exports;
}

function showFallback(canvas) {
    canvas.hidden = true;
    document.querySelector('[data-boids-controls]')?.setAttribute('hidden', '');
    document.querySelector('[data-boids-fallback]')?.removeAttribute('hidden');
}

export async function startBoids(canvas) {
    let boids;
    try {
        boids = await load();
    } catch {
        showFallback(canvas);
        return;
    }

    const context = canvas.getContext('2d');
    const statsEl = document.querySelector('[data-boids-stats]');
    const countInput = document.querySelector('[data-boids-count]');
    const countValue = document.querySelector('[data-boids-count-value]');
    const separationInput = document.querySelector('[data-boids-separation]');
    const alignmentInput = document.querySelector('[data-boids-alignment]');
    const cohesionInput = document.querySelector('[data-boids-cohesion]');
    const pauseButton = document.querySelector('[data-boids-pause]');

    boids.init((Math.random() * 2 ** 32) >>> 0, Number(countInput.value));

    const applyWeights = () => {
        boids.set_weights(Number(separationInput.value), Number(alignmentInput.value), Number(cohesionInput.value));
    };
    applyWeights();

    countInput.addEventListener('input', () => {
        boids.set_count(Number(countInput.value));
        countValue.textContent = String(boids.count());
    });
    [separationInput, alignmentInput, cohesionInput].forEach((input) => input.addEventListener('input', applyWeights));

    const renderPause = () => {
        const paused = boids.paused() === 1;
        pauseButton.textContent = paused ? '繼續' : '暫停';
        pauseButton.setAttribute('aria-pressed', String(paused));
    };
    const togglePause = () => {
        boids.set_paused(boids.paused() === 1 ? 0 : 1);
        renderPause();
    };
    pauseButton.addEventListener('click', togglePause);

    // Pointers currently held down, with their last position in canvas pixels.
    const held = new Map();

    const toCanvas = (event) => {
        const rect = canvas.getBoundingClientRect();

        return [
            Math.floor(((event.clientX - rect.left) * WIDTH) / rect.width),
            Math.floor(((event.clientY - rect.top) * HEIGHT) / rect.height),
        ];
    };

    // A second finger or Shift repels; the first press attracts.
    const syncPointer = (shift) => {
        if (held.size === 0) {
            boids.pointer(0, 0, 0);

            return;
        }

        const [x, y] = [...held.values()].at(-1);
        boids.pointer(x, y, shift || held.size > 1 ? REPEL : ATTRACT);
    };

    canvas.addEventListener('pointerdown', (event) => {
        // Only the primary button or a touch counts; a right click must not start pulling.
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        event.preventDefault();
        canvas.focus();
        canvas.setPointerCapture(event.pointerId);
        held.set(event.pointerId, toCanvas(event));
        syncPointer(event.shiftKey);
    });

    // A mouse with no button down only hovers, and the flock dodges it. Touch has no hover.
    const hover = (event) => {
        if (event.pointerType === 'mouse' && held.size === 0) {
            const [x, y] = toCanvas(event);
            boids.pointer(x, y, REPEL);
        }
    };

    canvas.addEventListener('pointermove', (event) => {
        if (held.has(event.pointerId)) {
            held.set(event.pointerId, toCanvas(event));
            syncPointer(event.shiftKey);
        } else {
            hover(event);
        }
    });

    canvas.addEventListener('pointerleave', () => {
        if (held.size === 0) {
            boids.pointer(0, 0, 0);
        }
    });

    const release = (event) => {
        held.delete(event.pointerId);
        syncPointer(event.shiftKey);
        // Let go while still over the canvas, and the flock goes back to dodging the cursor.
        if (canvas.matches(':hover')) {
            hover(event);
        }
    };
    // lostpointercapture follows pointerup and pointercancel, and also fires when capture is
    // lost any other way, so it is the one place a held pointer is let go.
    canvas.addEventListener('lostpointercapture', release);
    canvas.addEventListener('contextmenu', (event) => event.preventDefault());
    window.addEventListener('blur', () => {
        held.clear();
        syncPointer(false);
    });

    window.addEventListener('keydown', (event) => {
        if (event.key !== ' ' || event.repeat || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        const focused = document.activeElement;
        // Space already presses a focused button, and it scrolls the page unless the canvas
        // or a slider has focus, so only those two hand it to the simulation.
        if (focused === canvas || focused?.matches?.('input[type="range"]')) {
            event.preventDefault();
            togglePause();
        }
    });

    // requestAnimationFrame stops in a hidden tab; a held pointer would otherwise stay stuck.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            held.clear();
            syncPointer(false);
        }
    });

    let last = performance.now();
    let frames = 0;
    let computeMs = 0;
    let statsSince = last;

    const frame = (now) => {
        const dt = Math.max(0, Math.min(Math.round(now - last), MAX_STEP_MS));
        last = now;

        const before = performance.now();
        boids.tick(dt);
        computeMs += performance.now() - before;
        frames += 1;

        // The view is rebuilt every frame because wasm memory can grow and detach old buffers.
        const pixels = new Uint8ClampedArray(boids.memory.buffer, boids.frame_ptr(), WIDTH * HEIGHT * 4);
        context.putImageData(new ImageData(pixels, WIDTH, HEIGHT), 0, 0);

        if (now - statsSince >= STATS_INTERVAL_MS) {
            const fps = Math.round((frames * 1000) / (now - statsSince));
            statsEl.textContent = `${boids.count()} 隻，${fps} FPS，運算 ${(computeMs / frames).toFixed(1)} ms`;
            frames = 0;
            computeMs = 0;
            statsSince = now;
        }

        requestAnimationFrame(frame);
    };

    renderPause();
    requestAnimationFrame(frame);
}

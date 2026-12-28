import wasmUrl from '../../wasm/donut.wasm?url';

const REQUIRED = ['memory', 'init', 'frame_ptr', 'frame_len', 'tick', 'drag', 'set_speed', 'set_paused', 'paused'];
const MAX_STEP_MS = 50;
const STATS_INTERVAL_MS = 500;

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
        throw new Error(`donut.wasm is missing exports: ${missing.join(', ')}`);
    }

    return instance.exports;
}

function showFallback(pre) {
    pre.hidden = true;
    document.querySelector('[data-donut-controls]')?.setAttribute('hidden', '');
    document.querySelector('[data-donut-fallback]')?.removeAttribute('hidden');
}

export async function startDonut(pre) {
    let donut;
    try {
        donut = await load();
    } catch {
        showFallback(pre);
        return;
    }

    const statsEl = document.querySelector('[data-donut-stats]');
    const speedInput = document.querySelector('[data-donut-speed]');
    const speedValue = document.querySelector('[data-donut-speed-value]');
    const pauseButton = document.querySelector('[data-donut-pause]');
    const decoder = new TextDecoder();

    donut.init();

    const applySpeed = () => {
        donut.set_speed(Number(speedInput.value));
        speedValue.textContent = speedInput.value;
    };
    applySpeed();
    speedInput.addEventListener('input', applySpeed);

    const renderPause = () => {
        const paused = donut.paused() === 1;
        pauseButton.textContent = paused ? '繼續' : '暫停';
        pauseButton.setAttribute('aria-pressed', String(paused));
    };
    const togglePause = () => {
        donut.set_paused(donut.paused() === 1 ? 0 : 1);
        renderPause();
    };
    pauseButton.addEventListener('click', togglePause);

    // Dragging turns the donut by how far the pointer moved since the last event.
    let dragging = null;

    pre.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        event.preventDefault();
        pre.focus();
        pre.setPointerCapture(event.pointerId);
        dragging = { id: event.pointerId, x: event.clientX, y: event.clientY };
    });

    pre.addEventListener('pointermove', (event) => {
        if (dragging?.id !== event.pointerId) {
            return;
        }

        donut.drag(event.clientX - dragging.x, event.clientY - dragging.y);
        dragging.x = event.clientX;
        dragging.y = event.clientY;
    });

    // lostpointercapture follows pointerup and pointercancel, so it is the one place a drag ends.
    pre.addEventListener('lostpointercapture', () => {
        dragging = null;
    });
    pre.addEventListener('contextmenu', (event) => event.preventDefault());

    window.addEventListener('keydown', (event) => {
        if (event.key !== ' ' || event.repeat || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        const focused = document.activeElement;
        // Space already presses a focused button, and it scrolls the page unless the text
        // block or a slider has focus, so only those two hand it to the donut.
        if (focused === pre || focused?.matches?.('input[type="range"]')) {
            event.preventDefault();
            togglePause();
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
        donut.tick(dt);
        computeMs += performance.now() - before;
        frames += 1;

        // The view is rebuilt every frame because wasm memory can grow and detach old buffers.
        pre.textContent = decoder.decode(new Uint8Array(donut.memory.buffer, donut.frame_ptr(), donut.frame_len()));

        if (now - statsSince >= STATS_INTERVAL_MS) {
            const fps = Math.round((frames * 1000) / (now - statsSince));
            statsEl.textContent = `${fps} FPS，運算 ${(computeMs / frames).toFixed(2)} ms`;
            frames = 0;
            computeMs = 0;
            statsSince = now;
        }

        requestAnimationFrame(frame);
    };

    requestAnimationFrame(frame);
}

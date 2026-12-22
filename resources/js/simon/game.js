import wasmUrl from '../../wasm/simon.wasm?url';
import { createSound } from './sound.js';

const SIZE = 360;
const REQUIRED = ['memory', 'init', 'frame_ptr', 'tick', 'pointer_down', 'key_down', 'start', 'score', 'phase', 'lit_pad'];
const BEST_KEY = 'simon-best';
const SOUND_KEY = 'simon-sound';
const VOLUME_KEY = 'simon-volume';
const DEFAULT_VOLUME = 50;
const VOLUME_STEP = 5;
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

function readSound() {
    try {
        return localStorage.getItem(SOUND_KEY) === 'on';
    } catch {
        return false;
    }
}

function writeSound(on) {
    try {
        localStorage.setItem(SOUND_KEY, on ? 'on' : 'off');
    } catch {
        // Private windows and blocked storage just forget the choice.
    }
}

// A whole number from 0 to 100, snapped to the slider's step; anything else is the default.
function readVolume() {
    try {
        const raw = localStorage.getItem(VOLUME_KEY);
        if (raw === null || !/^\d+$/.test(raw) || Number(raw) > 100) {
            return DEFAULT_VOLUME;
        }

        return Math.round(Number(raw) / VOLUME_STEP) * VOLUME_STEP;
    } catch {
        return DEFAULT_VOLUME;
    }
}

function writeVolume(value) {
    try {
        localStorage.setItem(VOLUME_KEY, String(value));
    } catch {
        // Private windows and blocked storage just forget the volume.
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
    document.querySelector('[data-simon-sound-controls]')?.setAttribute('hidden', '');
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
    const sound = createSound();
    const soundButton = document.querySelector('[data-simon-sound]');
    const soundControls = document.querySelector('[data-simon-sound-controls]');
    const volumeInput = document.querySelector('[data-simon-volume]');
    const volumeValue = document.querySelector('[data-simon-volume-value]');
    let soundOn = sound.supported && readSound();
    let best = readBest();
    let shownPhase = -1;
    let shownScore = -1;
    let shownLit = -1;
    let last = performance.now();

    const renderSoundButton = () => {
        soundButton.textContent = soundOn ? '聲音：開' : '聲音：關';
        soundButton.setAttribute('aria-pressed', String(soundOn));
        volumeInput.disabled = !soundOn;
    };

    if (sound.supported) {
        const volume = readVolume();
        sound.setVolume(volume);
        volumeInput.value = String(volume);
        volumeValue.textContent = String(volume);

        sound.setEnabled(soundOn);
        renderSoundButton();

        soundButton.addEventListener('click', (event) => {
            soundOn = !soundOn;
            sound.setEnabled(soundOn);
            writeSound(soundOn);
            sound.unlock();
            renderSoundButton();

            // After a mouse or touch click the button keeps focus, and then Enter would flip
            // the sound again instead of starting the game. Hand focus back to the board.
            if (event.detail > 0) {
                canvas.focus();
            }
        });

        volumeInput.addEventListener('input', () => {
            const value = Number(volumeInput.value);
            sound.setVolume(value);
            writeVolume(value);
            volumeValue.textContent = String(value);
        });
    } else {
        soundControls.hidden = true;
    }

    bestEl.textContent = String(best);
    game.init((Math.random() * 2 ** 32) >>> 0);

    const sync = () => {
        const phase = game.phase();
        const score = game.score();
        if (phase === shownPhase && score === shownScore) {
            return;
        }

        if (phase === GAME_OVER && shownPhase !== GAME_OVER) {
            sound.playOver();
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

        // The game-over buzz replaces the pad tone, so no pad sounds once the game is over.
        const lit = game.phase() === GAME_OVER ? -1 : game.lit_pad();
        if (lit !== shownLit) {
            sound.setPad(lit);
            shownLit = lit;
        }

        requestAnimationFrame(frame);
    };

    canvas.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        sound.unlock();
        const rect = canvas.getBoundingClientRect();
        game.pointer_down(
            Math.floor(((event.clientX - rect.left) * SIZE) / rect.width),
            Math.floor(((event.clientY - rect.top) * SIZE) / rect.height),
        );
    });

    // Touch input only counts as a user gesture for audio when the finger lifts.
    canvas.addEventListener('pointerup', () => sound.unlock());

    // requestAnimationFrame stops in a hidden tab, so a playing tone would otherwise hang on.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            sound.setPad(-1);
            shownLit = -2;
        }
    });

    window.addEventListener('keydown', (event) => {
        // A held key repeats; one physical press must count as one press.
        if (event.repeat || event.ctrlKey || event.metaKey || event.altKey || event.target.closest?.('input:not([type="range"]), textarea, select')) {
            return;
        }

        sound.unlock();

        const focused = document.activeElement;
        // Enter and Space do nothing on a range slider, so after a player used the volume
        // slider the game can safely take them, as the status text promises.
        const onSlider = focused === volumeInput;
        // Q W / A S mirror the 2x2 layout. event.code is the physical key, so it also
        // works while a non-Latin input method is active.
        const padByCode = { KeyQ: 0, KeyW: 1, KeyA: 2, KeyS: 3 };
        if (['1', '2', '3', '4'].includes(event.key)) {
            game.key_down(Number(event.key) - 1);
        } else if (event.code in padByCode) {
            game.key_down(padByCode[event.code]);
        } else if (event.key === 'Enter' && (focused === canvas || focused === document.body || onSlider)) {
            // The status text promises Enter, so it must work on a freshly loaded page too.
            event.preventDefault();
            game.start();
        } else if (event.key === ' ' && (focused === canvas || onSlider)) {
            // Space still scrolls the page unless the canvas or the slider has focus.
            event.preventDefault();
            game.start();
        }
    });

    requestAnimationFrame(frame);
}

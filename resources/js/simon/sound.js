// Tones for Simon Says, synthesized with Web Audio. Every method is safe to call at any
// time: while sound is off, before the first user gesture, or without Web Audio support
// it simply does nothing, and nothing in the audio graph is created while sound is off.

const PAD_FREQUENCIES = [415, 310, 252, 209];
const PAD_VOLUME = 0.15;
const OVER_VOLUME = 0.12;
const OVER_FREQUENCY = 150;
const OVER_SECONDS = 0.4;
const FADE_SECONDS = 0.015;

export function createSound() {
    const AudioContextClass = window.AudioContext ?? window.webkitAudioContext;
    let enabled = false;
    let context = null;
    let padTone = null;
    let master = null;
    // Slider percent; 50 is the base loudness, 100 is twice as loud, 0 is silent.
    let volume = 50;

    const ignore = () => undefined;

    const stopPadTone = () => {
        if (!padTone) {
            return;
        }

        const { oscillator, gain } = padTone;
        padTone = null;

        try {
            const now = context.currentTime;
            gain.gain.cancelScheduledValues(now);
            gain.gain.setValueAtTime(gain.gain.value, now);
            gain.gain.linearRampToValueAtTime(0, now + FADE_SECONDS);
            oscillator.stop(now + FADE_SECONDS + 0.01);
        } catch {
            // The tone is already gone.
        }
    };

    const play = (type, frequency, volume, seconds) => {
        const oscillator = context.createOscillator();
        const gain = context.createGain();
        const now = context.currentTime;

        oscillator.type = type;
        oscillator.frequency.value = frequency;
        gain.gain.setValueAtTime(0, now);
        gain.gain.linearRampToValueAtTime(volume, now + FADE_SECONDS);
        if (seconds) {
            gain.gain.setValueAtTime(volume, now + seconds - FADE_SECONDS);
            gain.gain.linearRampToValueAtTime(0, now + seconds);
        }

        oscillator.connect(gain).connect(master);
        oscillator.start(now);
        // stop() throws if it is called before start().
        if (seconds) {
            oscillator.stop(now + seconds + 0.01);
        }

        return { oscillator, gain };
    };

    return {
        supported: Boolean(AudioContextClass),

        setEnabled(on) {
            enabled = on;

            if (!on) {
                stopPadTone();
                context?.suspend?.().catch(ignore);
            }
        },

        // Safe to call before the audio context exists: the value is applied once it does.
        setVolume(percent) {
            const value = Number(percent);
            if (!Number.isFinite(value)) {
                return;
            }

            volume = Math.min(100, Math.max(0, Math.round(value)));
            master?.gain.setTargetAtTime(volume / 50, context.currentTime, 0.01);
        },

        // Call from inside a user gesture: browsers refuse to start audio otherwise.
        unlock() {
            if (!enabled || !AudioContextClass) {
                return;
            }

            try {
                context ??= new AudioContextClass();
                if (!master) {
                    master = context.createGain();
                    master.gain.value = volume / 50;
                    master.connect(context.destination);
                }
                // iOS plays Web Audio as ambient sound, which the silent switch mutes.
                // Declaring playback makes it audible like music or video.
                if (navigator.audioSession) {
                    navigator.audioSession.type = 'playback';
                }
                context.resume?.().catch(ignore);
                // Older iOS only unlocks output after a source starts inside the gesture.
                const silence = context.createBufferSource();
                silence.buffer = context.createBuffer(1, 1, 22050);
                silence.connect(context.destination);
                silence.start(0);
            } catch {
                context = null;
                master = null;
            }
        },

        // 0 to 3 starts that pad's tone, -1 stops it.
        setPad(pad) {
            stopPadTone();

            if (!enabled || !context || !master || pad < 0 || pad >= PAD_FREQUENCIES.length) {
                return;
            }

            try {
                padTone = play('sine', PAD_FREQUENCIES[pad], PAD_VOLUME);
            } catch {
                padTone = null;
            }
        },

        // Not tracked like a pad tone, so a later setPad(-1) cannot cut it short.
        playOver() {
            stopPadTone();

            if (!enabled || !context || !master) {
                return;
            }

            try {
                play('sawtooth', OVER_FREQUENCY, OVER_VOLUME, OVER_SECONDS);
            } catch {
                // Sound is a nicety; never let it break the game.
            }
        },
    };
}

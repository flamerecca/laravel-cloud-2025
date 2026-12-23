//! The C ABI the browser calls. The page only moves pixels and forwards input.

use std::cell::RefCell;

use crate::flock::{Flock, Pointer, Weights, DEFAULT_COUNT};
use crate::render::{draw, FRAME_HEIGHT, FRAME_WIDTH};

struct State {
    flock: Flock,
    paused: bool,
    frame: Vec<u8>,
}

thread_local! {
    // WebAssembly here is single threaded, so a thread-local is just a global.
    static STATE: RefCell<State> = RefCell::new(State::new(1, DEFAULT_COUNT));
}

impl State {
    fn new(seed: u32, count: usize) -> Self {
        let mut state = State {
            flock: Flock::new(seed, count),
            paused: false,
            // Allocated once and never resized, so `frame_ptr` stays valid.
            frame: vec![0; FRAME_WIDTH * FRAME_HEIGHT * 4],
        };
        draw(&state.flock, &mut state.frame);
        state
    }
}

fn with_state<R>(f: impl FnOnce(&mut State) -> R) -> R {
    STATE.with(|state| f(&mut state.borrow_mut()))
}

#[no_mangle]
pub extern "C" fn init(seed: u32, count: u32) {
    with_state(|state| {
        // Reset in place: a new State would allocate a new frame and move `frame_ptr`.
        state.flock = Flock::new(seed, count as usize);
        state.paused = false;
        draw(&state.flock, &mut state.frame);
    });
}

#[no_mangle]
pub extern "C" fn frame_ptr() -> *const u8 {
    with_state(|state| state.frame.as_ptr())
}

#[no_mangle]
pub extern "C" fn tick(dt_ms: u32) {
    with_state(|state| {
        if !state.paused {
            state.flock.step(dt_ms);
        }
        draw(&state.flock, &mut state.frame);
    });
}

/// `mode` 1 attracts, 2 repels, anything else lets go.
#[no_mangle]
pub extern "C" fn pointer(x: i32, y: i32, mode: u32) {
    with_state(|state| {
        let (x, y) = (x as f32, y as f32);
        state.flock.set_pointer(match mode {
            1 => Pointer::Attract(x, y),
            2 => Pointer::Repel(x, y),
            _ => Pointer::None,
        });
    });
}

#[no_mangle]
pub extern "C" fn set_count(n: u32) {
    with_state(|state| state.flock.set_count(n as usize));
}

#[no_mangle]
pub extern "C" fn count() -> u32 {
    with_state(|state| state.flock.len() as u32)
}

/// Percentages: 100 is the default strength, 200 the strongest.
#[no_mangle]
pub extern "C" fn set_weights(separation: u32, alignment: u32, cohesion: u32) {
    with_state(|state| {
        state.flock.set_weights(Weights {
            separation: separation as f32 / 100.0,
            alignment: alignment as f32 / 100.0,
            cohesion: cohesion as f32 / 100.0,
        });
    });
}

#[no_mangle]
pub extern "C" fn set_paused(paused: u32) {
    with_state(|state| state.paused = paused != 0);
}

#[no_mangle]
pub extern "C" fn paused() -> u32 {
    with_state(|state| u32::from(state.paused))
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::render::{FRAME_HEIGHT, FRAME_WIDTH};

    fn frame() -> &'static [u8] {
        unsafe { std::slice::from_raw_parts(frame_ptr(), FRAME_WIDTH * FRAME_HEIGHT * 4) }
    }

    #[test]
    fn exports_drive_the_flock_and_the_frame() {
        init(7, 100);
        assert_eq!(count(), 100);
        assert!(!frame_ptr().is_null());

        tick(16);
        assert_eq!(&frame()[..4], &[0x15, 0x15, 0x15, 255]);
        assert!(frame().chunks(4).any(|p| p == [0xb5, 0xe8, 0x53, 255]));
    }

    #[test]
    fn count_and_weights_are_clamped() {
        init(7, 100);
        set_count(0);
        assert_eq!(count(), 1);
        set_count(99_999);
        assert_eq!(count(), 10_000);
        set_weights(9999, 0, 100);
        tick(16);
    }

    #[test]
    fn one_boid_is_a_few_pixels() {
        for seed in 1..20 {
            init(seed, 1);
            tick(16);
            let lit = frame().chunks(4).filter(|p| *p == [0xb5, 0xe8, 0x53, 255]).count();
            assert!((1..=8).contains(&lit), "seed {seed}: {lit} pixels");
        }
    }

    #[test]
    fn pointer_is_safe() {
        init(7, 100);
        pointer(-5, i32::MAX, 1);
        tick(16);
        pointer(0, 0, 9);
        tick(16);
        pointer(0, 0, 0);
        tick(16);
    }

    #[test]
    fn pause_freezes_but_still_draws() {
        init(7, 100);
        tick(16);
        set_paused(1);
        assert_eq!(paused(), 1);
        let before = frame().to_vec();
        tick(16);
        assert_eq!(frame(), &before[..]);
        set_paused(0);
        tick(16);
        assert_ne!(frame(), &before[..]);
    }

    #[test]
    fn init_resets() {
        init(7, 100);
        set_count(300);
        set_paused(1);
        init(7, 100);
        assert_eq!(count(), 100);
        assert_eq!(paused(), 0);
    }
}

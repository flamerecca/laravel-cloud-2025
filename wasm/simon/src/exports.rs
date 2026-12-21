//! The C ABI the browser calls. The page only moves pixels and forwards input.

use std::cell::RefCell;

use crate::game::Game;
use crate::render::{draw, HEIGHT, WIDTH};

struct State {
    game: Game,
    frame: Vec<u8>,
}

thread_local! {
    // WebAssembly here is single threaded, so a thread-local is just a global.
    static STATE: RefCell<State> = RefCell::new(State::new(1));
}

impl State {
    fn new(seed: u32) -> Self {
        let mut state = State {
            game: Game::new(seed),
            // Allocated once and never resized, so `frame_ptr` stays valid.
            frame: vec![0; WIDTH * HEIGHT * 4],
        };
        draw(&state.game, &mut state.frame);
        state
    }
}

fn with_state<R>(f: impl FnOnce(&mut State) -> R) -> R {
    STATE.with(|state| f(&mut state.borrow_mut()))
}

#[no_mangle]
pub extern "C" fn init(seed: u32) {
    with_state(|state| {
        state.game = Game::new(seed);
        draw(&state.game, &mut state.frame);
    });
}

#[no_mangle]
pub extern "C" fn frame_ptr() -> *const u8 {
    with_state(|state| state.frame.as_ptr())
}

#[no_mangle]
pub extern "C" fn tick(dt_ms: u32) {
    with_state(|state| {
        state.game.tick(dt_ms);
        draw(&state.game, &mut state.frame);
    });
}

#[no_mangle]
pub extern "C" fn pointer_down(x: i32, y: i32) {
    with_state(|state| state.game.pointer(x, y));
}

#[no_mangle]
pub extern "C" fn key_down(pad: u32) {
    if pad <= 3 {
        with_state(|state| state.game.press(pad as u8));
    }
}

#[no_mangle]
pub extern "C" fn start() {
    with_state(|state| state.game.start());
}

#[no_mangle]
pub extern "C" fn score() -> u32 {
    with_state(|state| state.game.score())
}

/// The pad that is lit right now, 0 to 3, or -1 when none is. The page uses it to play tones.
#[no_mangle]
pub extern "C" fn lit_pad() -> i32 {
    with_state(|state| state.game.lit_pad().map_or(-1, i32::from))
}

#[no_mangle]
pub extern "C" fn phase() -> u32 {
    with_state(|state| state.game.phase() as u32)
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn exports_drive_the_game_and_the_frame() {
        init(7);
        assert_eq!(phase(), 0);
        assert!(!frame_ptr().is_null());

        start();
        assert_eq!(phase(), 1);

        // Out-of-range pads and pointers are ignored.
        key_down(9);
        pointer_down(-5, i32::MAX);
        assert_eq!(phase(), 1);

        for _ in 0..40 {
            tick(100);
        }
        assert_eq!(phase(), 2);
        assert_eq!(score(), 0);

        // The frame is redrawn by tick: the background pixel is opaque terminal color.
        let frame = unsafe { std::slice::from_raw_parts(frame_ptr(), 4) };
        assert_eq!(frame, &[0x15, 0x15, 0x15, 255]);
    }

    #[test]
    fn init_resets_a_running_game() {
        init(7);
        start();
        init(7);
        assert_eq!(phase(), 0);
        assert_eq!(score(), 0);
    }

    #[test]
    fn lit_pad_follows_the_game() {
        init(7);
        assert_eq!(lit_pad(), -1);
        start();
        assert_eq!(lit_pad(), -1);
        for _ in 0..6 {
            tick(100);
        }
        assert!((0..=3).contains(&lit_pad()));
        for _ in 0..6 {
            tick(100);
        }
        assert_eq!(lit_pad(), -1);
        assert_eq!(phase(), 2);
    }
}

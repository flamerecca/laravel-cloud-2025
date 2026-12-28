//! The C ABI the browser calls. The page only decodes text and forwards input.

use std::cell::RefCell;

use crate::donut::{Donut, FRAME_LEN};

struct State {
    donut: Donut,
    paused: bool,
    // Allocated once and never resized, so `frame_ptr` stays valid.
    frame: [u8; FRAME_LEN],
}

thread_local! {
    // WebAssembly here is single threaded, so a thread-local is just a global.
    static STATE: RefCell<State> = RefCell::new(State::new());
}

impl State {
    fn new() -> Self {
        let mut state = State {
            donut: Donut::new(),
            paused: false,
            frame: [b' '; FRAME_LEN],
        };
        state.donut.render(&mut state.frame);
        state
    }

    fn draw(&mut self) {
        self.donut.render(&mut self.frame);
    }
}

fn with_state<R>(f: impl FnOnce(&mut State) -> R) -> R {
    STATE.with(|state| f(&mut state.borrow_mut()))
}

#[no_mangle]
pub extern "C" fn init() {
    with_state(|state| {
        // Reset in place: a new State would move `frame_ptr`.
        state.donut = Donut::new();
        state.paused = false;
        state.draw();
    });
}

#[no_mangle]
pub extern "C" fn frame_ptr() -> *const u8 {
    with_state(|state| state.frame.as_ptr())
}

#[no_mangle]
pub extern "C" fn frame_len() -> u32 {
    FRAME_LEN as u32
}

#[no_mangle]
pub extern "C" fn tick(dt_ms: u32) {
    with_state(|state| {
        if !state.paused {
            state.donut.step(dt_ms);
        }
        state.draw();
    });
}

#[no_mangle]
pub extern "C" fn drag(dx: f32, dy: f32) {
    with_state(|state| {
        state.donut.drag(dx, dy);
        state.draw();
    });
}

#[no_mangle]
pub extern "C" fn set_speed(percent: u32) {
    with_state(|state| state.donut.set_speed(percent));
}

#[no_mangle]
pub extern "C" fn set_paused(on: u32) {
    with_state(|state| state.paused = on != 0);
}

#[no_mangle]
pub extern "C" fn paused() -> u32 {
    with_state(|state| state.paused as u32)
}

#[cfg(test)]
mod tests {
    use super::*;

    fn text() -> Vec<u8> {
        let ptr = frame_ptr();
        unsafe { std::slice::from_raw_parts(ptr, frame_len() as usize) }.to_vec()
    }

    #[test]
    fn paused_tick_keeps_the_frame_but_drag_still_turns() {
        init();
        set_paused(1);
        assert_eq!(paused(), 1);
        let before = text();
        tick(16);
        assert_eq!(text(), before);

        drag(30.0, 10.0);
        assert_ne!(text(), before);

        set_paused(0);
        init();
    }

    #[test]
    fn frame_is_stable_in_memory_and_has_the_documented_length() {
        init();
        let first = frame_ptr();
        tick(16);
        init();

        assert_eq!(frame_ptr(), first);
        assert_eq!(frame_len() as usize, 81 * 24);
    }
}

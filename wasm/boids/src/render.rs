//! Software renderer: draws the flock into an RGBA buffer owned by wasm memory.

use crate::flock::Flock;

pub const FRAME_WIDTH: usize = 640;
pub const FRAME_HEIGHT: usize = 400;

const BACKGROUND: [u8; 4] = [0x15, 0x15, 0x15, 255];
const PHOSPHOR: [u8; 4] = [0xb5, 0xe8, 0x53, 255];

/// Each boid is a small triangle pointing the way it flies.
const NOSE: f32 = 2.25;
const TAIL: f32 = 1.5;
const HALF_WIDTH: f32 = 1.25;

pub fn draw(flock: &Flock, frame: &mut [u8]) {
    for pixel in frame.chunks_exact_mut(4) {
        pixel.copy_from_slice(&BACKGROUND);
    }

    for i in 0..flock.len() {
        let (x, y) = (flock.x[i], flock.y[i]);
        let speed = (flock.vx[i] * flock.vx[i] + flock.vy[i] * flock.vy[i]).sqrt();
        if speed <= 0.0 {
            continue;
        }
        let (dx, dy) = (flock.vx[i] / speed, flock.vy[i] / speed);
        let (px, py) = (-dy, dx);

        let tip = (x + dx * NOSE, y + dy * NOSE);
        let left = (x - dx * TAIL + px * HALF_WIDTH, y - dy * TAIL + py * HALF_WIDTH);
        let right = (x - dx * TAIL - px * HALF_WIDTH, y - dy * TAIL - py * HALF_WIDTH);
        fill_triangle(frame, tip, left, right);
    }
}

fn edge(a: (f32, f32), b: (f32, f32), p: (f32, f32)) -> f32 {
    (b.0 - a.0) * (p.1 - a.1) - (b.1 - a.1) * (p.0 - a.0)
}

fn fill_triangle(frame: &mut [u8], a: (f32, f32), b: (f32, f32), c: (f32, f32)) {
    let min_x = a.0.min(b.0).min(c.0).floor().max(0.0) as usize;
    let max_x = (a.0.max(b.0).max(c.0).ceil().max(0.0) as usize).min(FRAME_WIDTH - 1);
    let min_y = a.1.min(b.1).min(c.1).floor().max(0.0) as usize;
    let max_y = (a.1.max(b.1).max(c.1).ceil().max(0.0) as usize).min(FRAME_HEIGHT - 1);

    for py in min_y..=max_y {
        for px in min_x..=max_x {
            let p = (px as f32 + 0.5, py as f32 + 0.5);
            let (w0, w1, w2) = (edge(b, c, p), edge(c, a, p), edge(a, b, p));
            // Either winding order counts as inside.
            if (w0 >= 0.0 && w1 >= 0.0 && w2 >= 0.0) || (w0 <= 0.0 && w1 <= 0.0 && w2 <= 0.0) {
                let at = (py * FRAME_WIDTH + px) * 4;
                frame[at..at + 4].copy_from_slice(&PHOSPHOR);
            }
        }
    }
}

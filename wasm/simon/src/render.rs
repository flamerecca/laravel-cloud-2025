//! Software renderer: draws the whole game into an RGBA buffer owned by wasm memory.

use crate::game::{hit_test, Game, Hit, Phase};

pub const WIDTH: usize = 360;
pub const HEIGHT: usize = 360;

const BACKGROUND: [u8; 3] = [0x15, 0x15, 0x15];
const PHOSPHOR: [u8; 3] = [0xb5, 0xe8, 0x53];
const CENTER_FILL: [u8; 3] = [0x1c, 0x1c, 0x1c];

/// Bright colors for the four pads: green, red, yellow, blue.
const PAD_COLORS: [[u8; 3]; 4] = [
    [60, 220, 110],
    [235, 70, 70],
    [240, 200, 60],
    [70, 130, 240],
];

/// The board is a disc; the pads are quarter circles inside it.
const DISC_RADIUS: i32 = 176;
const RIM_WIDTH: i32 = 2;
const DISC_BODY: [u8; 3] = [0x1c, 0x1c, 0x1c];

const DIGIT_SCALE: usize = 4;
const DIGIT_WIDTH: usize = 5 * DIGIT_SCALE;
const DIGIT_HEIGHT: usize = 7 * DIGIT_SCALE;
const DIGIT_GAP: usize = DIGIT_SCALE;

/// 5 x 7 bitmap digits, one row per entry, the lowest 5 bits of each byte.
const FONT: [[u8; 7]; 10] = [
    [
        0b01110, 0b10001, 0b10011, 0b10101, 0b11001, 0b10001, 0b01110,
    ],
    [
        0b00100, 0b01100, 0b00100, 0b00100, 0b00100, 0b00100, 0b01110,
    ],
    [
        0b01110, 0b10001, 0b00001, 0b00010, 0b00100, 0b01000, 0b11111,
    ],
    [
        0b11110, 0b00001, 0b00001, 0b01110, 0b00001, 0b00001, 0b11110,
    ],
    [
        0b00010, 0b00110, 0b01010, 0b10010, 0b11111, 0b00010, 0b00010,
    ],
    [
        0b11111, 0b10000, 0b11110, 0b00001, 0b00001, 0b10001, 0b01110,
    ],
    [
        0b00110, 0b01000, 0b10000, 0b11110, 0b10001, 0b10001, 0b01110,
    ],
    [
        0b11111, 0b00001, 0b00010, 0b00100, 0b01000, 0b01000, 0b01000,
    ],
    [
        0b01110, 0b10001, 0b10001, 0b01110, 0b10001, 0b10001, 0b01110,
    ],
    [
        0b01110, 0b10001, 0b10001, 0b01111, 0b00001, 0b00010, 0b01100,
    ],
];

pub fn draw(game: &Game, buf: &mut [u8]) {
    assert_eq!(
        buf.len(),
        WIDTH * HEIGHT * 4,
        "frame buffer has the wrong size"
    );

    fill_rect(buf, 0, 0, WIDTH, HEIGHT, BACKGROUND);

    // Percent of the bright color shown on pads that are not lit.
    let idle_percent = if game.phase() == Phase::GameOver {
        12
    } else {
        30
    };
    draw_disc(buf, game, idle_percent);

    draw_center(buf);
    if game.phase() == Phase::Idle {
        draw_start_triangle(buf);
    } else {
        draw_score(buf, game.score());
    }
}

fn scale(color: [u8; 3], percent: u32) -> [u8; 3] {
    color.map(|c| (u32::from(c) * percent / 100) as u8)
}

fn put(buf: &mut [u8], x: usize, y: usize, color: [u8; 3]) {
    let i = (y * WIDTH + x) * 4;
    buf[i..i + 4].copy_from_slice(&[color[0], color[1], color[2], 255]);
}

fn fill_rect(buf: &mut [u8], x: usize, y: usize, w: usize, h: usize, color: [u8; 3]) {
    for row in y..(y + h).min(HEIGHT) {
        for col in x..(x + w).min(WIDTH) {
            put(buf, col, row, color);
        }
    }
}

fn draw_disc(buf: &mut [u8], game: &Game, idle_percent: u32) {
    let rim_color = scale(PHOSPHOR, 60);
    let lit = game.lit_pad();
    for y in 4..(HEIGHT as i32 - 4) {
        for x in 4..(WIDTH as i32 - 4) {
            let (dx, dy) = (x - 180, y - 180);
            let d2 = dx * dx + dy * dy;
            if d2 > DISC_RADIUS * DISC_RADIUS {
                continue;
            }
            let inner = DISC_RADIUS - RIM_WIDTH;
            let color = if d2 >= inner * inner {
                rim_color
            } else if let Some(Hit::Pad(pad)) = hit_test(x, y) {
                if lit == Some(pad) {
                    PAD_COLORS[usize::from(pad)]
                } else {
                    scale(PAD_COLORS[usize::from(pad)], idle_percent)
                }
            } else {
                DISC_BODY
            };
            put(buf, x as usize, y as usize, color);
        }
    }
}

fn draw_center(buf: &mut [u8]) {
    for y in 130..230usize {
        for x in 130..230usize {
            let (dx, dy) = (x as i32 - 180, y as i32 - 180);
            let d2 = dx * dx + dy * dy;
            if d2 <= 44 * 44 {
                put(buf, x, y, CENTER_FILL);
            } else if d2 <= 48 * 48 {
                put(buf, x, y, PHOSPHOR);
            }
        }
    }
}

fn draw_start_triangle(buf: &mut [u8]) {
    for y in 160..=200usize {
        for x in 170..=198usize {
            let half_height = (198 - x) as i32 * 20 / 28;
            if (y as i32 - 180).abs() <= half_height {
                put(buf, x, y, PHOSPHOR);
            }
        }
    }
}

fn draw_score(buf: &mut [u8], score: u32) {
    let text = score.min(999).to_string();
    let count = text.len();
    let width = count * DIGIT_WIDTH + (count - 1) * DIGIT_GAP;
    let left = 180 - width / 2;
    let top = 180 - DIGIT_HEIGHT / 2;
    for (index, ch) in text.bytes().enumerate() {
        let glyph = &FONT[usize::from(ch - b'0')];
        let origin = left + index * (DIGIT_WIDTH + DIGIT_GAP);
        for (row, bits) in glyph.iter().enumerate() {
            for col in 0..5 {
                if bits & (1 << (4 - col)) != 0 {
                    fill_rect(
                        buf,
                        origin + col * DIGIT_SCALE,
                        top + row * DIGIT_SCALE,
                        DIGIT_SCALE,
                        DIGIT_SCALE,
                        PHOSPHOR,
                    );
                }
            }
        }
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::game::Phase;

    fn buffer() -> Vec<u8> {
        vec![0; WIDTH * HEIGHT * 4]
    }

    fn pixel(buf: &[u8], x: usize, y: usize) -> [u8; 4] {
        let i = (y * WIDTH + x) * 4;
        [buf[i], buf[i + 1], buf[i + 2], buf[i + 3]]
    }

    fn brightness(p: [u8; 4]) -> u32 {
        u32::from(p[0]) + u32::from(p[1]) + u32::from(p[2])
    }

    fn started(seed: u32) -> Game {
        let mut g = Game::new(seed);
        g.start();
        g
    }

    fn to_waiting(g: &mut Game) {
        while g.phase() == Phase::Showing {
            g.tick(100);
        }
    }

    fn center_region(buf: &[u8]) -> Vec<[u8; 4]> {
        let mut out = Vec::new();
        for y in 150..210 {
            for x in 150..210 {
                out.push(pixel(buf, x, y));
            }
        }
        out
    }

    #[test]
    fn buffer_has_expected_size_and_opaque_alpha() {
        let mut buf = buffer();
        draw(&Game::new(1), &mut buf);
        assert_eq!(buf.len(), 360 * 360 * 4);
        assert!(buf.chunks(4).all(|p| p[3] == 255));
    }

    #[test]
    fn background_pixel_is_terminal_color() {
        let mut buf = buffer();
        draw(&Game::new(1), &mut buf);
        assert_eq!(&pixel(&buf, 2, 2)[..3], &[0x15, 0x15, 0x15]);
    }

    #[test]
    fn lit_pad_is_brighter_than_idle_pad() {
        let seed = (0..).find(|&s| started(s).sequence()[0] == 0).unwrap();
        let mut g = started(seed);
        let mut dark = buffer();
        draw(&g, &mut dark);
        for _ in 0..6 {
            g.tick(100);
        }
        assert_eq!(g.lit_pad(), Some(0));
        let mut lit = buffer();
        draw(&g, &mut lit);
        assert!(brightness(pixel(&lit, 90, 90)) > brightness(pixel(&dark, 90, 90)));
        assert_eq!(pixel(&lit, 270, 90), pixel(&dark, 270, 90));
        assert_eq!(pixel(&lit, 90, 270), pixel(&dark, 90, 270));
        assert_eq!(pixel(&lit, 270, 270), pixel(&dark, 270, 270));
    }

    #[test]
    fn center_shows_score_digits() {
        let mut g = started(3);
        to_waiting(&mut g);
        let mut zero = buffer();
        draw(&g, &mut zero);
        g.score = 7;
        let mut seven = buffer();
        draw(&g, &mut seven);
        assert_ne!(center_region(&zero), center_region(&seven));
    }

    #[test]
    fn game_over_dims_pads() {
        let mut g = started(3);
        to_waiting(&mut g);
        let mut waiting = buffer();
        draw(&g, &mut waiting);
        g.press((g.sequence()[0] + 1) % 4);
        assert_eq!(g.phase(), Phase::GameOver);
        let mut over = buffer();
        draw(&g, &mut over);
        // The pressed pad flashes, so compare a pad that was not touched.
        let untouched = |pad: u8| pad != (g.sequence()[0] + 1) % 4;
        let (x, y) = [(90, 90), (270, 90), (90, 270), (270, 270)]
            [(0..4u8).find(|&p| untouched(p)).unwrap() as usize];
        assert!(brightness(pixel(&over, x, y)) < brightness(pixel(&waiting, x, y)));
    }

    #[test]
    fn draw_never_panics_for_score_999() {
        let mut g = started(3);
        g.score = 999;
        let mut buf = buffer();
        draw(&g, &mut buf);
    }

    #[test]
    fn disc_corner_is_background() {
        let mut buf = buffer();
        draw(&Game::new(1), &mut buf);
        assert_eq!(&pixel(&buf, 10, 10)[..3], &[0x15, 0x15, 0x15]);
    }

    #[test]
    fn rim_is_tinted_phosphor() {
        let mut buf = buffer();
        draw(&Game::new(1), &mut buf);
        let rim = pixel(&buf, 180, 5);
        assert!(
            rim[1] > rim[0] && rim[0] > rim[2],
            "rim is not green-tinted: {rim:?}"
        );
        assert!(brightness(rim) > brightness(pixel(&buf, 2, 2)));
    }

    #[test]
    fn cross_gap_shows_the_disc_body() {
        let mut buf = buffer();
        draw(&Game::new(1), &mut buf);
        assert_eq!(&pixel(&buf, 178, 100)[..3], &[0x1c, 0x1c, 0x1c]);
        assert_eq!(&pixel(&buf, 100, 178)[..3], &[0x1c, 0x1c, 0x1c]);
    }

    #[test]
    fn lit_pad_uses_the_exact_pad_color() {
        let seed = (0..).find(|&s| started(s).sequence()[0] == 0).unwrap();
        let mut g = started(seed);
        for _ in 0..6 {
            g.tick(100);
        }
        assert_eq!(g.lit_pad(), Some(0));
        let mut buf = buffer();
        draw(&g, &mut buf);
        assert_eq!(&pixel(&buf, 90, 90)[..3], &[60, 220, 110]);
    }
}

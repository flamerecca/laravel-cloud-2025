//! The donut itself: a torus sampled in 3D, rotated, depth-buffered and shaded with characters.

pub const COLS: usize = 80;
pub const ROWS: usize = 24;
/// Every row is `COLS` characters followed by a newline.
pub const FRAME_LEN: usize = (COLS + 1) * ROWS;
pub const MAX_STEP_MS: u32 = 50;
pub const MAX_SPEED: u32 = 300;

const SHADES: &[u8] = b".,-~:;=!*#$@";
const TAU: f32 = std::f32::consts::TAU;
// Radius of the tube, distance of the tube from the centre, and distance of the eye.
const R1: f32 = 1.0;
const R2: f32 = 2.0;
const K2: f32 = 5.0;
// Characters are about twice as tall as wide, so the vertical scale is half the horizontal.
const K1_X: f32 = 30.0;
const K1_Y: f32 = 15.0;
const THETA_STEP: f32 = 0.07;
const PHI_STEP: f32 = 0.02;
// Radians per millisecond at 100 percent speed.
const A_RATE: f32 = 0.0012;
const B_RATE: f32 = 0.0006;
const DRAG_GAIN: f32 = 0.01;
const MAX_DRAG: f32 = 1000.0;

pub struct Donut {
    a: f32,
    b: f32,
    speed: u32,
}

impl Donut {
    pub fn new() -> Self {
        Self::with_angles(0.6, 0.3)
    }

    pub fn with_angles(a: f32, b: f32) -> Self {
        Donut { a, b, speed: 100 }
    }

    pub fn step(&mut self, dt_ms: u32) {
        let dt = dt_ms.min(MAX_STEP_MS) as f32;
        let speed = self.speed as f32 / 100.0;

        self.a = (self.a + A_RATE * speed * dt).rem_euclid(TAU);
        self.b = (self.b + B_RATE * speed * dt).rem_euclid(TAU);
    }

    pub fn set_speed(&mut self, percent: u32) {
        self.speed = percent.min(MAX_SPEED);
    }

    /// Turns the donut by a pointer movement in pixels. Anything that is not a finite number is ignored.
    pub fn drag(&mut self, dx: f32, dy: f32) {
        if dx.is_finite() && dy.is_finite() {
            self.b = (self.b + dx.clamp(-MAX_DRAG, MAX_DRAG) * DRAG_GAIN).rem_euclid(TAU);
            self.a = (self.a + dy.clamp(-MAX_DRAG, MAX_DRAG) * DRAG_GAIN).rem_euclid(TAU);
        }
    }

    pub fn render(&self, out: &mut [u8; FRAME_LEN]) {
        out.fill(b' ');
        for row in 0..ROWS {
            out[row * (COLS + 1) + COLS] = b'\n';
        }

        let mut depth = [0.0_f32; COLS * ROWS];
        let (sin_a, cos_a) = self.a.sin_cos();
        let (sin_b, cos_b) = self.b.sin_cos();

        let mut theta = 0.0_f32;
        while theta < TAU {
            let (sin_t, cos_t) = theta.sin_cos();
            let circle_x = R2 + R1 * cos_t;
            let circle_y = R1 * sin_t;

            let mut phi = 0.0_f32;
            while phi < TAU {
                let (sin_p, cos_p) = phi.sin_cos();

                let x =
                    circle_x * (cos_b * cos_p + sin_a * sin_b * sin_p) - circle_y * cos_a * sin_b;
                let y =
                    circle_x * (sin_b * cos_p - sin_a * cos_b * sin_p) + circle_y * cos_a * cos_b;
                let z = K2 + cos_a * circle_x * sin_p + circle_y * sin_a;
                let one_over_z = 1.0 / z;

                let column = (COLS as f32 / 2.0 + K1_X * one_over_z * x) as i32;
                let row = (ROWS as f32 / 2.0 - K1_Y * one_over_z * y) as i32;

                // Surface normal dotted with the light, which comes from above and behind the eye.
                let light = cos_p * cos_t * sin_b - cos_a * cos_t * sin_p - sin_a * sin_t
                    + cos_b * (cos_a * sin_t - cos_t * sin_a * sin_p);

                if light > 0.0
                    && (0..COLS as i32).contains(&column)
                    && (0..ROWS as i32).contains(&row)
                {
                    let cell = row as usize * COLS + column as usize;
                    if one_over_z > depth[cell] {
                        depth[cell] = one_over_z;
                        let shade = ((light * 8.0) as usize).min(SHADES.len() - 1);
                        out[row as usize * (COLS + 1) + column as usize] = SHADES[shade];
                    }
                }

                phi += PHI_STEP;
            }
            theta += THETA_STEP;
        }
    }
}

impl Default for Donut {
    fn default() -> Self {
        Self::new()
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn frame(donut: &Donut) -> [u8; FRAME_LEN] {
        let mut out = [0; FRAME_LEN];
        donut.render(&mut out);
        out
    }

    fn lit(frame: &[u8; FRAME_LEN]) -> usize {
        frame.iter().filter(|c| SHADES.contains(c)).count()
    }

    #[test]
    fn frame_has_fixed_shape() {
        let out = frame(&Donut::new());

        for row in 0..ROWS {
            assert_eq!(out[row * (COLS + 1) + COLS], b'\n');
        }
        assert!(out
            .iter()
            .all(|c| *c == b' ' || *c == b'\n' || SHADES.contains(c)));
    }

    #[test]
    fn frame_has_a_ring_with_a_hole() {
        let out = frame(&Donut::with_angles(std::f32::consts::FRAC_PI_2, 0.0));

        assert!(lit(&out) > 300, "only {} lit characters", lit(&out));
        assert!(out.contains(&b'@') || out.contains(&b'$'));
        assert!(out.contains(&b'.') || out.contains(&b','));
        let centre = (ROWS / 2) * (COLS + 1) + COLS / 2;
        assert_eq!(out[centre], b' ');
    }

    #[test]
    fn same_steps_same_frame() {
        let (mut one, mut two) = (Donut::new(), Donut::new());
        for _ in 0..100 {
            one.step(16);
            two.step(16);
        }

        assert_eq!(frame(&one), frame(&two));
        assert_ne!(frame(&one), frame(&Donut::new()));
    }

    #[test]
    fn speed_is_clamped_and_finite() {
        let mut donut = Donut::new();
        donut.set_speed(u32::MAX);
        for _ in 0..1000 {
            donut.step(50);
        }

        assert!(lit(&frame(&donut)) > 0);

        let mut fast = Donut::new();
        fast.set_speed(MAX_SPEED);
        let mut capped = Donut::new();
        capped.set_speed(u32::MAX);
        fast.step(16);
        capped.step(16);
        assert_eq!(frame(&fast), frame(&capped));
    }

    #[test]
    fn zero_speed_stands_still() {
        let mut donut = Donut::new();
        donut.set_speed(0);
        let before = frame(&donut);
        donut.step(50);

        assert_eq!(frame(&donut), before);
    }

    #[test]
    fn drag_with_bad_numbers_is_safe() {
        let mut donut = Donut::new();
        let before = frame(&donut);
        donut.drag(f32::NAN, f32::INFINITY);

        assert_eq!(frame(&donut), before);

        donut.drag(1.0e30, -1.0e30);
        let out = frame(&donut);
        assert_eq!(out[COLS], b'\n');
        assert!(lit(&out) > 0);
    }

    #[test]
    fn drag_turns_the_donut() {
        let mut donut = Donut::new();
        let before = frame(&donut);
        donut.drag(40.0, 25.0);

        assert_ne!(frame(&donut), before);
    }

    #[test]
    fn dt_is_capped() {
        let (mut huge, mut capped) = (Donut::new(), Donut::new());
        huge.step(u32::MAX);
        capped.step(MAX_STEP_MS);

        assert_eq!(frame(&huge), frame(&capped));
    }
}

//! The flock: pure simulation, no drawing and no browser, so `cargo test` can cover it.

pub const WIDTH: f32 = 640.0;
pub const HEIGHT: f32 = 400.0;
pub const MAX_COUNT: usize = 10_000;
pub const DEFAULT_COUNT: usize = 1000;
pub const MAX_SPEED: f32 = 4.0;

#[derive(Clone, Copy, Debug, PartialEq)]
pub struct Weights {
    pub separation: f32,
    pub alignment: f32,
    pub cohesion: f32,
}

impl Default for Weights {
    fn default() -> Self {
        Weights { separation: 1.0, alignment: 1.0, cohesion: 1.0 }
    }
}

#[derive(Clone, Copy, Debug, PartialEq)]
pub enum Pointer {
    None,
    Attract(f32, f32),
    Repel(f32, f32),
}

const MIN_SPEED: f32 = 1.0;
const NEIGHBOR_RADIUS: f32 = 20.0;
const SEPARATION_RADIUS: f32 = 15.0;
const POINTER_RADIUS: f32 = 150.0;
const SEPARATION_GAIN: f32 = 0.3;
const ALIGNMENT_GAIN: f32 = 0.05;
const COHESION_GAIN: f32 = 0.003;
const POINTER_GAIN: f32 = 0.2;
/// One simulation step is 16 ms; longer frames scale the step, up to this many milliseconds.
const MAX_DT_MS: u32 = 50;
const STEP_MS: f32 = 16.0;

const COLS: usize = (WIDTH / NEIGHBOR_RADIUS) as usize;
const ROWS: usize = (HEIGHT / NEIGHBOR_RADIUS) as usize;

pub struct Flock {
    pub x: Vec<f32>,
    pub y: Vec<f32>,
    pub vx: Vec<f32>,
    pub vy: Vec<f32>,
    rng: u32,
    weights: Weights,
    pointer: Pointer,
    // Scratch buffers, kept between steps so a step does not allocate.
    next_vx: Vec<f32>,
    next_vy: Vec<f32>,
    cell_start: Vec<usize>,
    order: Vec<usize>,
}

impl Flock {
    pub fn new(seed: u32, count: usize) -> Flock {
        let mut flock = Flock {
            x: Vec::with_capacity(MAX_COUNT),
            y: Vec::with_capacity(MAX_COUNT),
            vx: Vec::with_capacity(MAX_COUNT),
            vy: Vec::with_capacity(MAX_COUNT),
            // xorshift32 never leaves zero, so a zero seed needs a stand-in.
            rng: if seed == 0 { 0x9E37_79B9 } else { seed },
            weights: Weights::default(),
            pointer: Pointer::None,
            next_vx: Vec::with_capacity(MAX_COUNT),
            next_vy: Vec::with_capacity(MAX_COUNT),
            cell_start: vec![0; COLS * ROWS + 1],
            order: Vec::with_capacity(MAX_COUNT),
        };
        flock.set_count(count);
        flock
    }

    fn random(&mut self) -> f32 {
        self.rng ^= self.rng << 13;
        self.rng ^= self.rng >> 17;
        self.rng ^= self.rng << 5;
        (self.rng >> 8) as f32 / 16_777_216.0
    }

    fn spawn(&mut self) {
        let angle = self.random() * std::f32::consts::TAU;
        let speed = MIN_SPEED + self.random() * (MAX_SPEED - MIN_SPEED);
        let (x, y) = (self.random() * WIDTH, self.random() * HEIGHT);
        self.x.push(x);
        self.y.push(y);
        self.vx.push(angle.cos() * speed);
        self.vy.push(angle.sin() * speed);
    }

    pub fn set_count(&mut self, count: usize) {
        let count = count.clamp(1, MAX_COUNT);
        while self.x.len() < count {
            self.spawn();
        }
        self.x.truncate(count);
        self.y.truncate(count);
        self.vx.truncate(count);
        self.vy.truncate(count);
    }

    pub fn set_weights(&mut self, w: Weights) {
        let clamp = |v: f32| if v.is_nan() { 1.0 } else { v.clamp(0.0, 2.0) };
        self.weights = Weights {
            separation: clamp(w.separation),
            alignment: clamp(w.alignment),
            cohesion: clamp(w.cohesion),
        };
    }

    pub fn set_pointer(&mut self, p: Pointer) {
        self.pointer = p;
    }

    pub fn len(&self) -> usize {
        self.x.len()
    }

    #[cfg(test)]
    fn weights(&self) -> Weights {
        self.weights
    }

    fn cell_of(&self, i: usize) -> usize {
        let col = ((self.x[i] / NEIGHBOR_RADIUS) as usize).min(COLS - 1);
        let row = ((self.y[i] / NEIGHBOR_RADIUS) as usize).min(ROWS - 1);
        row * COLS + col
    }

    /// Sorts the boids into grid cells with a counting sort, so a boid only looks at its own
    /// cell and the eight around it instead of at the whole flock.
    fn build_grid(&mut self) {
        let n = self.len();
        self.cell_start.iter_mut().for_each(|c| *c = 0);
        for i in 0..n {
            let cell = self.cell_of(i);
            self.cell_start[cell + 1] += 1;
        }
        for c in 0..COLS * ROWS {
            self.cell_start[c + 1] += self.cell_start[c];
        }
        self.order.clear();
        self.order.resize(n, 0);
        let mut fill = self.cell_start.clone();
        for i in 0..n {
            let cell = self.cell_of(i);
            self.order[fill[cell]] = i;
            fill[cell] += 1;
        }
    }

    pub fn step(&mut self, dt_ms: u32) {
        let scale = dt_ms.min(MAX_DT_MS) as f32 / STEP_MS;
        if scale == 0.0 {
            return;
        }

        let n = self.len();
        self.build_grid();
        self.next_vx.clear();
        self.next_vy.clear();

        for i in 0..n {
            let (px, py) = (self.x[i], self.y[i]);
            let col = ((px / NEIGHBOR_RADIUS) as usize).min(COLS - 1);
            let row = ((py / NEIGHBOR_RADIUS) as usize).min(ROWS - 1);

            let (mut sep_x, mut sep_y) = (0.0, 0.0);
            let (mut avg_vx, mut avg_vy, mut avg_x, mut avg_y) = (0.0, 0.0, 0.0, 0.0);
            let mut neighbors = 0.0;

            for r in row.saturating_sub(1)..=(row + 1).min(ROWS - 1) {
                for c in col.saturating_sub(1)..=(col + 1).min(COLS - 1) {
                    let cell = r * COLS + c;
                    for &j in &self.order[self.cell_start[cell]..self.cell_start[cell + 1]] {
                        if j == i {
                            continue;
                        }
                        let (dx, dy) = (px - self.x[j], py - self.y[j]);
                        let d2 = dx * dx + dy * dy;
                        if d2 >= NEIGHBOR_RADIUS * NEIGHBOR_RADIUS {
                            continue;
                        }
                        neighbors += 1.0;
                        avg_vx += self.vx[j];
                        avg_vy += self.vy[j];
                        avg_x += self.x[j];
                        avg_y += self.y[j];
                        // Boids on the very same point have no direction to be pushed in.
                        if d2 > 1e-6 && d2 < SEPARATION_RADIUS * SEPARATION_RADIUS {
                            let d = d2.sqrt();
                            let push = (1.0 - d / SEPARATION_RADIUS) / d;
                            sep_x += dx * push;
                            sep_y += dy * push;
                        }
                    }
                }
            }

            let w = self.weights;
            let (mut ax, mut ay) = (sep_x * SEPARATION_GAIN * w.separation, sep_y * SEPARATION_GAIN * w.separation);
            if neighbors > 0.0 {
                ax += (avg_vx / neighbors - self.vx[i]) * ALIGNMENT_GAIN * w.alignment;
                ay += (avg_vy / neighbors - self.vy[i]) * ALIGNMENT_GAIN * w.alignment;
                ax += (avg_x / neighbors - px) * COHESION_GAIN * w.cohesion;
                ay += (avg_y / neighbors - py) * COHESION_GAIN * w.cohesion;
            }

            let (target, sign) = match self.pointer {
                Pointer::Attract(tx, ty) => (Some((tx, ty)), 1.0),
                Pointer::Repel(tx, ty) => (Some((tx, ty)), -1.0),
                Pointer::None => (None, 0.0),
            };
            if let Some((tx, ty)) = target {
                let (dx, dy) = (tx - px, ty - py);
                let d2 = dx * dx + dy * dy;
                if d2 > 1e-6 && d2 < POINTER_RADIUS * POINTER_RADIUS {
                    let d = d2.sqrt();
                    let pull = sign * POINTER_GAIN * (1.0 - d / POINTER_RADIUS) / d;
                    ax += dx * pull;
                    ay += dy * pull;
                }
            }

            self.next_vx.push(self.vx[i] + ax * scale);
            self.next_vy.push(self.vy[i] + ay * scale);
        }

        for i in 0..n {
            let (mut vx, mut vy) = (self.next_vx[i], self.next_vy[i]);
            let mut speed = (vx * vx + vy * vy).sqrt();
            if speed < 1e-6 {
                // A boid that came to a stop picks a fresh heading.
                let angle = self.random() * std::f32::consts::TAU;
                vx = angle.cos();
                vy = angle.sin();
                speed = 1.0;
            }
            let target = speed.clamp(MIN_SPEED, MAX_SPEED);
            self.vx[i] = vx / speed * target;
            self.vy[i] = vy / speed * target;

            self.x[i] = wrap(self.x[i] + self.vx[i] * scale, WIDTH);
            self.y[i] = wrap(self.y[i] + self.vy[i] * scale, HEIGHT);
        }
    }
}

/// Wraps into `[0, limit)`. `rem_euclid` can round up to exactly `limit` for a tiny negative value.
fn wrap(value: f32, limit: f32) -> f32 {
    let wrapped = value.rem_euclid(limit);
    if wrapped >= limit {
        0.0
    } else {
        wrapped
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn mean_distance_to_center(f: &Flock) -> f32 {
        let n = f.len() as f32;
        f.x.iter()
            .zip(&f.y)
            .map(|(x, y)| ((x - 320.0).powi(2) + (y - 200.0).powi(2)).sqrt())
            .sum::<f32>()
            / n
    }

    fn run(seed: u32, count: usize, steps: usize, pointer: Pointer) -> Flock {
        let mut f = Flock::new(seed, count);
        f.set_pointer(pointer);
        for _ in 0..steps {
            f.step(16);
        }
        f
    }

    #[test]
    fn new_clamps_count() {
        assert_eq!(Flock::new(1, 0).len(), 1);
        assert_eq!(Flock::new(1, 99999).len(), MAX_COUNT);
    }

    #[test]
    fn same_seed_same_result() {
        let a = run(7, 200, 100, Pointer::None);
        let b = run(7, 200, 100, Pointer::None);
        let c = run(8, 200, 100, Pointer::None);
        assert_eq!(a.x, b.x);
        assert_eq!(a.y, b.y);
        assert_ne!(a.x, c.x);
    }

    #[test]
    fn positions_stay_inside_after_wrapping() {
        let f = run(3, 1000, 200, Pointer::None);
        assert!(f.x.iter().all(|x| (0.0..WIDTH).contains(x)));
        assert!(f.y.iter().all(|y| (0.0..HEIGHT).contains(y)));
    }

    #[test]
    fn speed_is_bounded() {
        let f = run(3, 500, 100, Pointer::None);
        for i in 0..f.len() {
            let s = (f.vx[i].powi(2) + f.vy[i].powi(2)).sqrt();
            assert!(s > 0.0 && s <= MAX_SPEED + 1e-3, "speed {s}");
        }
    }

    #[test]
    fn coincident_boids_stay_finite() {
        let mut f = Flock::new(1, 50);
        for i in 0..f.len() {
            f.x[i] = 100.0;
            f.y[i] = 100.0;
            f.vx[i] = 0.0;
            f.vy[i] = 0.0;
        }
        for _ in 0..10 {
            f.step(16);
        }
        for i in 0..f.len() {
            assert!(f.x[i].is_finite() && f.y[i].is_finite() && f.vx[i].is_finite() && f.vy[i].is_finite());
        }
    }

    #[test]
    fn dt_is_capped() {
        let mut f = Flock::new(1, 100);
        let (x0, y0) = (f.x.clone(), f.y.clone());
        f.step(0);
        assert_eq!(f.x, x0);
        assert_eq!(f.y, y0);
        f.step(1_000_000);
        for i in 0..f.len() {
            let dx = (f.x[i] - x0[i]).abs().min(WIDTH - (f.x[i] - x0[i]).abs());
            let dy = (f.y[i] - y0[i]).abs().min(HEIGHT - (f.y[i] - y0[i]).abs());
            assert!(dx <= MAX_SPEED * 4.0 && dy <= MAX_SPEED * 4.0);
        }
    }

    #[test]
    fn set_count_grow_and_shrink() {
        let mut f = Flock::new(1, 100);
        f.set_count(300);
        assert_eq!(f.len(), 300);
        f.set_count(50);
        assert_eq!(f.len(), 50);
        assert!(f.x.len() == f.y.len() && f.y.len() == f.vx.len() && f.vx.len() == f.vy.len());
    }

    #[test]
    fn attract_pulls_the_flock_closer() {
        let plain = mean_distance_to_center(&run(5, 500, 100, Pointer::None));
        let pulled = mean_distance_to_center(&run(5, 500, 100, Pointer::Attract(320.0, 200.0)));
        let pushed = mean_distance_to_center(&run(5, 500, 100, Pointer::Repel(320.0, 200.0)));
        assert!(pulled < plain, "{pulled} vs {plain}");
        assert!(pushed > plain, "{pushed} vs {plain}");
    }

    #[test]
    fn pointer_outside_canvas_is_safe() {
        let f = run(2, 200, 10, Pointer::Attract(-1e9, f32::MAX));
        assert!(f.x.iter().chain(&f.y).chain(&f.vx).chain(&f.vy).all(|v| v.is_finite()));
        assert!(f.x.iter().all(|x| (0.0..WIDTH).contains(x)));
        assert!(f.y.iter().all(|y| (0.0..HEIGHT).contains(y)));
    }

    #[test]
    fn weights_are_clamped() {
        let mut f = Flock::new(1, 10);
        f.set_weights(Weights { separation: 99.0, alignment: -5.0, cohesion: 1.0 });
        assert_eq!(f.weights(), Weights { separation: 2.0, alignment: 0.0, cohesion: 1.0 });
    }
}

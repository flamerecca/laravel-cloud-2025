//! Simon Says game core: pure logic with no rendering, so it can be tested natively.

pub const SIZE: i32 = 360;

const CENTER: i64 = 180;
const CENTER_RADIUS: i64 = 48;
const PAD_INNER_RADIUS: i64 = 52;
const PAD_OUTER_RADIUS: i64 = 164;
const LEAD_IN_MS: u32 = 600;
const ROUND_PAUSE_MS: u32 = 800;
const FLASH_MS: u32 = 200;
const TIMEOUT_MS: u32 = 3000;
const MAX_TICK_MS: u32 = 100;
const MAX_SCORE: u32 = 999;

#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Phase {
    Idle = 0,
    Showing = 1,
    Waiting = 2,
    GameOver = 3,
}

#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Hit {
    Pad(u8),
    Center,
}

/// Maps a canvas coordinate to a pad or the center circle. The board is a disc: four
/// quarter-circle pads separated by an 8 px cross, with the center circle on top.
/// This is the only place that defines the pad shapes; the renderer asks it per pixel.
pub fn hit_test(x: i32, y: i32) -> Option<Hit> {
    let (dx, dy) = (i64::from(x) - CENTER, i64::from(y) - CENTER);
    let r2 = dx * dx + dy * dy;
    if r2 <= CENTER_RADIUS * CENTER_RADIUS {
        return Some(Hit::Center);
    }
    if r2 < PAD_INNER_RADIUS * PAD_INNER_RADIUS || r2 > PAD_OUTER_RADIUS * PAD_OUTER_RADIUS {
        return None;
    }
    if (-4..4).contains(&dx) || (-4..4).contains(&dy) {
        return None;
    }
    let row = if dy < 0 { 0 } else { 2 };
    let column = if dx < 0 { 0 } else { 1 };
    Some(Hit::Pad(row + column))
}

/// How long each step stays lit in the given round (1-based).
pub fn lit_ms(round: u32) -> u32 {
    600u32
        .saturating_sub(30u32.saturating_mul(round.saturating_sub(1)))
        .max(250)
}

/// How long the dark gap between two steps lasts in the given round (1-based).
pub fn gap_ms(round: u32) -> u32 {
    200u32
        .saturating_sub(10u32.saturating_mul(round.saturating_sub(1)))
        .max(100)
}

pub struct Game {
    rng: u32,
    sequence: Vec<u8>,
    phase: Phase,
    pub(crate) score: u32,
    /// Milliseconds spent in the current Showing phase.
    show_ms: u32,
    /// Pause before the first step is lit.
    lead_ms: u32,
    input_index: usize,
    since_input: u32,
    flash: Option<(u8, u32)>,
}

impl Game {
    pub fn new(seed: u32) -> Self {
        Game {
            rng: seed,
            sequence: Vec::new(),
            phase: Phase::Idle,
            score: 0,
            show_ms: 0,
            lead_ms: LEAD_IN_MS,
            input_index: 0,
            since_input: 0,
            flash: None,
        }
    }

    pub fn phase(&self) -> Phase {
        self.phase
    }

    pub fn score(&self) -> u32 {
        self.score
    }

    pub fn sequence(&self) -> &[u8] {
        &self.sequence
    }

    pub fn since_input_ms(&self) -> u32 {
        self.since_input
    }

    /// The pad that should be drawn lit right now.
    pub fn lit_pad(&self) -> Option<u8> {
        match self.phase {
            Phase::Showing => self.scheduled_pad().or_else(|| {
                self.flash
                    .filter(|_| self.show_ms < self.lead_ms)
                    .map(|(pad, _)| pad)
            }),
            _ => self.flash.map(|(pad, _)| pad),
        }
    }

    /// Starts a new game. Only works from Idle or GameOver.
    pub fn start(&mut self) {
        if !matches!(self.phase, Phase::Idle | Phase::GameOver) {
            return;
        }
        self.sequence.clear();
        self.score = 0;
        self.flash = None;
        self.begin_round(LEAD_IN_MS);
    }

    /// A pad press from the player. Ignored unless the game is waiting for input.
    pub fn press(&mut self, pad: u8) {
        if pad > 3 || self.phase != Phase::Waiting {
            return;
        }
        self.flash = Some((pad, FLASH_MS));
        if pad != self.sequence[self.input_index] {
            self.phase = Phase::GameOver;
            return;
        }
        self.input_index += 1;
        self.since_input = 0;
        if self.input_index == self.sequence.len() {
            self.score = (self.score + 1).min(MAX_SCORE);
            self.begin_round(ROUND_PAUSE_MS);
        }
    }

    pub fn pointer(&mut self, x: i32, y: i32) {
        match hit_test(x, y) {
            Some(Hit::Pad(pad)) => self.press(pad),
            Some(Hit::Center) => self.start(),
            None => {}
        }
    }

    /// Advances time. One call moves at most `MAX_TICK_MS`, so a tab that was in the
    /// background cannot make the player time out the moment it comes back.
    pub fn tick(&mut self, dt_ms: u32) {
        let dt = dt_ms.min(MAX_TICK_MS);
        self.flash = match self.flash {
            Some((pad, left)) if left > dt => Some((pad, left - dt)),
            _ => None,
        };
        match self.phase {
            Phase::Showing => {
                self.show_ms += dt;
                if self.show_ms >= self.show_total_ms() {
                    self.phase = Phase::Waiting;
                    self.input_index = 0;
                    self.since_input = 0;
                }
            }
            Phase::Waiting => {
                self.since_input += dt;
                if self.since_input >= TIMEOUT_MS {
                    self.phase = Phase::GameOver;
                }
            }
            Phase::Idle | Phase::GameOver => {}
        }
    }

    fn begin_round(&mut self, lead_ms: u32) {
        self.rng = self.rng.wrapping_mul(1_664_525).wrapping_add(1_013_904_223);
        self.sequence.push(((self.rng >> 16) & 3) as u8);
        self.phase = Phase::Showing;
        self.show_ms = 0;
        self.lead_ms = lead_ms;
        self.input_index = 0;
        self.since_input = 0;
    }

    fn round(&self) -> u32 {
        self.sequence.len() as u32
    }

    fn show_total_ms(&self) -> u32 {
        let round = self.round();
        let period = lit_ms(round) + gap_ms(round);
        self.lead_ms + (round - 1) * period + lit_ms(round)
    }

    fn scheduled_pad(&self) -> Option<u8> {
        let offset = self.show_ms.checked_sub(self.lead_ms)?;
        let round = self.round();
        let period = lit_ms(round) + gap_ms(round);
        let index = (offset / period) as usize;
        if offset % period < lit_ms(round) {
            self.sequence.get(index).copied()
        } else {
            None
        }
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn advance(g: &mut Game, mut ms: u32) {
        while ms > 0 {
            let step = ms.min(100);
            g.tick(step);
            ms -= step;
        }
    }

    fn play_to_waiting(g: &mut Game) {
        for _ in 0..10_000 {
            if g.phase() != Phase::Showing {
                return;
            }
            g.tick(100);
        }
        panic!("showing never ended");
    }

    fn play_correct(g: &mut Game) {
        for pad in g.sequence().to_vec() {
            g.press(pad);
        }
    }

    fn started(seed: u32) -> Game {
        let mut g = Game::new(seed);
        g.start();
        g
    }

    #[test]
    fn same_seed_gives_same_sequence() {
        let mut a = started(42);
        let mut b = started(42);
        for _ in 0..5 {
            play_to_waiting(&mut a);
            play_to_waiting(&mut b);
            play_correct(&mut a);
            play_correct(&mut b);
        }
        assert_eq!(a.sequence(), b.sequence());
        assert_eq!(a.sequence().len(), 6);
        assert!(a.sequence().iter().all(|&p| p <= 3));

        let mut x = started(1);
        let mut y = started(2);
        for _ in 0..8 {
            play_to_waiting(&mut x);
            play_to_waiting(&mut y);
            play_correct(&mut x);
            play_correct(&mut y);
        }
        assert_ne!(x.sequence()[..8], y.sequence()[..8]);
    }

    #[test]
    fn hit_test_maps_quadrants() {
        assert_eq!(hit_test(90, 90), Some(Hit::Pad(0)));
        assert_eq!(hit_test(270, 90), Some(Hit::Pad(1)));
        assert_eq!(hit_test(90, 270), Some(Hit::Pad(2)));
        assert_eq!(hit_test(270, 270), Some(Hit::Pad(3)));
        assert_eq!(hit_test(180, 180), Some(Hit::Center));
    }

    #[test]
    fn hit_test_ignores_gaps_and_outside() {
        for (x, y) in [
            (4, 4),
            (180, 100),
            (-1, 50),
            (50, -1),
            (360, 360),
            (i32::MAX, i32::MIN),
        ] {
            assert_eq!(hit_test(x, y), None, "({x}, {y})");
        }
    }

    #[test]
    fn showing_replays_sequence_with_timing() {
        let mut g = started(7);
        let first = g.sequence()[0];
        assert_eq!(g.phase(), Phase::Showing);
        advance(&mut g, 599);
        assert_eq!(g.lit_pad(), None);
        advance(&mut g, 1);
        assert_eq!(g.lit_pad(), Some(first));
        advance(&mut g, 599);
        assert_eq!(g.lit_pad(), Some(first));
        advance(&mut g, 1);
        assert_eq!(g.phase(), Phase::Waiting);
        assert_eq!(g.lit_pad(), None);
    }

    #[test]
    fn correct_round_advances_score() {
        let mut g = started(7);
        play_to_waiting(&mut g);
        play_correct(&mut g);
        assert_eq!(g.score(), 1);
        assert_eq!(g.phase(), Phase::Showing);
        assert_eq!(g.sequence().len(), 2);
        let first = g.sequence()[0];
        let second = g.sequence()[1];
        // 800 ms pause, then 570 ms lit, 190 ms gap, then the second step.
        advance(&mut g, 799);
        assert_eq!(g.lit_pad(), None);
        advance(&mut g, 1);
        assert_eq!(g.lit_pad(), Some(first));
        advance(&mut g, 570);
        assert_eq!(g.lit_pad(), None);
        advance(&mut g, 190);
        assert_eq!(g.lit_pad(), Some(second));
    }

    #[test]
    fn wrong_press_ends_game() {
        let mut g = started(7);
        play_to_waiting(&mut g);
        let wrong = (g.sequence()[0] + 1) % 4;
        g.press(wrong);
        assert_eq!(g.phase(), Phase::GameOver);
        assert_eq!(g.score(), 0);
    }

    #[test]
    fn timeout_ends_game() {
        let mut g = started(7);
        play_to_waiting(&mut g);
        advance(&mut g, 2999);
        assert_eq!(g.phase(), Phase::Waiting);
        g.tick(1);
        assert_eq!(g.phase(), Phase::GameOver);
    }

    #[test]
    fn tick_is_capped_per_call() {
        let mut g = started(7);
        play_to_waiting(&mut g);
        g.tick(60_000);
        assert_eq!(g.phase(), Phase::Waiting);
        assert_eq!(g.since_input_ms(), 100);
    }

    #[test]
    fn input_ignored_while_showing() {
        let mut g = started(7);
        let before = g.sequence().to_vec();
        g.press(0);
        g.pointer(90, 90);
        assert_eq!(g.phase(), Phase::Showing);
        assert_eq!(g.sequence(), before.as_slice());
    }

    #[test]
    fn start_only_from_idle_or_game_over() {
        let mut g = started(7);
        play_to_waiting(&mut g);
        let before = g.sequence().to_vec();
        g.start();
        assert_eq!(g.phase(), Phase::Waiting);
        assert_eq!(g.sequence(), before.as_slice());

        g.press((before[0] + 1) % 4);
        assert_eq!(g.phase(), Phase::GameOver);
        g.start();
        assert_eq!(g.phase(), Phase::Showing);
        assert_eq!(g.score(), 0);
        assert_eq!(g.sequence().len(), 1);
    }

    #[test]
    fn pointer_center_starts_game() {
        let mut g = Game::new(7);
        assert_eq!(g.phase(), Phase::Idle);
        g.pointer(180, 180);
        assert_eq!(g.phase(), Phase::Showing);
    }

    #[test]
    fn speed_floors() {
        assert_eq!(lit_ms(1), 600);
        assert_eq!(gap_ms(1), 200);
        for round in 30..200 {
            assert!(lit_ms(round) >= 250);
            assert!(gap_ms(round) >= 100);
        }
        assert_eq!(lit_ms(30), 250);
        assert_eq!(gap_ms(30), 100);
    }

    #[test]
    fn score_caps_at_999() {
        let mut g = started(7);
        play_to_waiting(&mut g);
        g.score = 999;
        play_correct(&mut g);
        assert_eq!(g.score(), 999);
    }

    #[test]
    fn hit_test_follows_the_disc_shape() {
        let cases = [
            ((70, 70), Some(Hit::Pad(0))),
            ((60, 60), None),
            ((295, 295), Some(Hit::Pad(3))),
            ((296, 296), None),
            ((100, 180), None),
            ((100, 183), None),
            ((100, 184), Some(Hit::Pad(2))),
            ((100, 175), Some(Hit::Pad(0))),
            ((213, 213), Some(Hit::Center)),
            ((214, 214), None),
            ((219, 219), Some(Hit::Pad(3))),
            ((200, 180), Some(Hit::Center)),
            ((180, 20), None),
            ((20, 20), None),
        ];
        for ((x, y), expected) in cases {
            assert_eq!(hit_test(x, y), expected, "({x}, {y})");
        }
    }
}

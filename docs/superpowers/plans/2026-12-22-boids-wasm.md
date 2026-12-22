# Boids 鳥群模擬 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 新增 `/boids` 頁面，一個由 Rust 編成 wasm 計算與繪製的鳥群模擬，並在首頁連結列加入入口。

**Architecture:** 照搬 Simon Says。`wasm/boids/` 是不含依賴的 Rust 專案，`Flock` 是純邏輯，匯出層擁有 640 x 400 RGBA 影格緩衝區並繪圖。JS 每個影格呼叫 `tick`，把緩衝區複製到 `<canvas>`，轉送指標與鍵盤，並顯示 FPS 與每影格運算毫秒數。編好的 `.wasm` 放 `resources/wasm/boids.wasm` 並 commit。

**Tech Stack:** Rust 2021 edition 目標 `wasm32-unknown-unknown`、Vite 的 `?url` 匯入、Blade、Pest。本機 PHP 是 `~/.config/herd-lite/bin/php`。

**Spec:** `docs/superpowers/specs/2026-12-22-boids-wasm-design.md`

## Global Constraints

- 不使用 `wasm-bindgen`，不新增 npm 套件，不新增 Cargo 依賴。
- 畫布 640 x 400，黑底 `#151515`，鳥用 phosphor 綠 `#b5e853` 的小三角形。
- 預設 1000 隻，上限 4000，下限 1。
- 頁面網址 `/boids`，路由名稱 `boids`，路由檔 `routes/web/boids.php`，在 `bootstrap/app.php` 於 `fallback.php` 之前註冊。
- 頁面文字使用台灣正體中文，中英文之間加半形空格，句中不用括號補充。
- 不做音效、設定儲存、伺服器端功能。
- 完成前執行 `vendor/bin/pint --dirty`，最後跑 `php artisan test --compact` 與 `cargo test`。

## Review Focus

- 數量被設成 0 或超過 4000：夾在 1 到 4000，不 panic。
- 所有鳥在同一點、速度為 0：不出現除以零或 NaN，位置與速度永遠是有限數。
- `dt` 為 0 或極大：`dt` 夾在 0 到 50 毫秒，鳥不會瞬移出界。
- 指標在畫布外、負座標、極大值：不 panic，鳥仍留在畫面內。
- 相同種子與數量產生相同的前 100 步結果。
- 暫停時 `tick` 不改變位置，但畫面仍會重繪。
- 瀏覽器不支援 WebAssembly、載入失敗或 `.wasm` 過期缺少匯出：頁面顯示文字說明，不丟錯。

---

### Task 1: Flock 純邏輯

**Files:**
- Create: `wasm/boids/Cargo.toml`（照 `wasm/simon/Cargo.toml`，name 改為 `boids`）
- Create: `wasm/boids/src/lib.rs`（宣告 `pub mod flock;`、`pub mod render;`、`pub mod exports;`，後兩個在 Task 2 才建立，這個 task 先只宣告 `flock`）
- Create: `wasm/boids/src/flock.rs`
- Modify: `.gitignore` 加 `/wasm/boids/target`

**Interfaces:**
- Produces（Task 2 使用）:
  - `pub const WIDTH: f32 = 640.0; pub const HEIGHT: f32 = 400.0; pub const MAX_COUNT: usize = 4000; pub const DEFAULT_COUNT: usize = 1000;`
  - `pub struct Weights { pub separation: f32, pub alignment: f32, pub cohesion: f32 }`，`impl Default`，三個值預設 1.0，合法範圍 0.0 到 2.0。
  - `pub enum Pointer { None, Attract(f32, f32), Repel(f32, f32) }`
  - `pub struct Flock`，欄位 `pub x: Vec<f32>, pub y: Vec<f32>, pub vx: Vec<f32>, pub vy: Vec<f32>`，另有私有的種子狀態、格子與 `weights`、`pointer`。
  - `Flock::new(seed: u32, count: usize) -> Flock`
  - `Flock::step(&mut self, dt_ms: u32)`
  - `Flock::set_count(&mut self, count: usize)`，夾在 1 到 `MAX_COUNT`，增加時用內部隨機數生成新鳥，減少時截斷。
  - `Flock::set_weights(&mut self, w: Weights)`，每個值夾在 0.0 到 2.0。
  - `Flock::set_pointer(&mut self, p: Pointer)`
  - `Flock::len(&self) -> usize`

- [ ] **Step 1: 寫失敗的測試**，放在 `flock.rs` 的 `#[cfg(test)] mod tests`，測試名稱與斷言：
  - `new_clamps_count`：`Flock::new(1, 0).len() == 1`，`Flock::new(1, 99999).len() == MAX_COUNT`。
  - `same_seed_same_result`：兩個 `Flock::new(7, 200)` 各 `step(16)` 100 次後 `x`、`y` 逐項相等；種子 8 的結果與 7 不同。
  - `positions_stay_inside_after_wrapping`：1000 隻跑 200 步，所有 `x` 在 `[0, WIDTH)`、`y` 在 `[0, HEIGHT)`。
  - `speed_is_bounded`：跑 100 步後每隻速度大小大於 0 且不超過 `MAX_SPEED`（常數 4.0 像素每步，自行定義為 `pub const`）。
  - `coincident_boids_stay_finite`：`set_count` 後手動把所有 `x`、`y` 設成同一點、`vx`、`vy` 設 0，`step(16)` 10 次，所有值 `is_finite()`。
  - `dt_is_capped`：`step(1_000_000)` 前後單隻位移不超過 `MAX_SPEED * 4.0`（相當於 50 毫秒的步數上限），且 `step(0)` 不改變任何位置。
  - `set_count_grow_and_shrink`：從 100 增到 300 再降到 50，`len()` 依序為 300、50，且 `x.len() == y.len() == vx.len() == vy.len()`。
  - `attract_pulls_the_flock_closer`：500 隻跑 100 步，量平均到 `(320, 200)` 的距離；另一個相同種子的 flock 設 `Attract(320.0, 200.0)` 跑 100 步，平均距離較小。`Repel` 同理，較大。
  - `pointer_outside_canvas_is_safe`：`Attract(-1e9, f32::MAX)` 跑 10 步，所有值 `is_finite()`，位置仍在界內。
  - `weights_are_clamped`：`set_weights(Weights { separation: 99.0, alignment: -5.0, cohesion: 1.0 })` 後內部值為 2.0、0.0、1.0，用一個 `#[cfg(test)] fn weights(&self) -> Weights` 讀取。

- [ ] **Step 2: 執行確認失敗**：`cd wasm/boids && cargo test`，預期因 `flock` 未實作而編譯失敗或測試失敗。

- [ ] **Step 3: 實作 `flock.rs`。** 隨機數用 xorshift32，種子 0 要換成非零常數。每步：把鳥放進邊長 `NEIGHBOR_RADIUS`（常數 40.0）的格子，每隻只看自己與相鄰八格；三條規則是分離（半徑 `SEPARATION_RADIUS` 15.0 內推開）、對齊（鄰居平均速度）、聚合（鄰居平均位置），各乘上 `weights`；指標在 150 像素內吸引或驅散，力道隨距離遞減；加速度後把速度夾在 `MIN_SPEED`（1.0）到 `MAX_SPEED`，再位移並環繞邊界。位移用 `step_scale = dt / 16.0`，`dt` 先夾在 0 到 50。所有除法在分母為 0 時略過該項。預設係數與半徑以畫面好看、4000 隻仍順暢為準。格子用預先配置的 `Vec`，避免每步重新配置記憶體。

- [ ] **Step 4: 執行確認通過**：`cd wasm/boids && cargo test`，預期全部通過。

- [ ] **Step 5: Commit**

```bash
git add wasm/boids .gitignore
git commit -m "Add the Boids flock simulation in Rust"
```

---

### Task 2: 繪圖、匯出與建置

**Files:**
- Create: `wasm/boids/src/render.rs`
- Create: `wasm/boids/src/exports.rs`
- Create: `wasm/boids/build.sh`（照 `wasm/simon/build.sh`，名稱改 boids）
- Create: `wasm/boids/README.md`（照 `wasm/simon/README.md`，說明三個檔案的分工與建置、測試指令）
- Modify: `wasm/boids/src/lib.rs`（加入 `render`、`exports` 模組）
- Create: `resources/wasm/boids.wasm`（由 build.sh 產生）

**Interfaces:**
- Consumes: Task 1 的 `Flock`、`Weights`、`Pointer`、`WIDTH`、`HEIGHT`、`DEFAULT_COUNT`、`MAX_COUNT`。
- Produces（Task 3 的 JS 依賴這些匯出名稱，`C ABI`，皆 `#[no_mangle] pub extern "C"`）:
  - `init(seed: u32, count: u32)`
  - `frame_ptr() -> *const u8`，緩衝區 640 x 400 x 4 位元組，配置一次不再改變大小。
  - `tick(dt_ms: u32)`：未暫停時 `step`，然後一律重繪。
  - `pointer(x: i32, y: i32, mode: u32)`：mode 0 取消、1 吸引、2 驅散。
  - `set_count(n: u32)`、`count() -> u32`
  - `set_weights(separation: u32, alignment: u32, cohesion: u32)`，單位為百分比 0 到 200。
  - `set_paused(paused: u32)`、`paused() -> u32`
- `render.rs`：`pub fn draw(flock: &Flock, frame: &mut [u8])`，先填背景，再為每隻鳥畫朝向速度方向的實心小三角形（長約 6 像素），畫素寫入需做邊界檢查。

- [ ] **Step 1: 寫失敗的測試**，在 `exports.rs` 的 tests：
  - `exports_drive_the_flock_and_the_frame`：`init(7, 100)`，`count() == 100`，`frame_ptr()` 非空；`tick(16)` 後第一個像素是 `[0x15, 0x15, 0x15, 255]`，且整個緩衝區至少有一個像素等於 phosphor 綠 `[0xb5, 0xe8, 0x53, 255]`。
  - `count_and_weights_are_clamped`：`set_count(0)` 後 `count() == 1`，`set_count(99999)` 後 `count() == 4000`；`set_weights(9999, 0, 100)` 不 panic。
  - `pointer_is_safe`：`pointer(-5, i32::MAX, 1)`、`pointer(0, 0, 9)`、`pointer(0, 0, 0)` 後 `tick(16)` 不 panic。
  - `pause_freezes_but_still_draws`：`init(7, 100)`，`set_paused(1)`，記下緩衝區複本，`tick(16)` 後緩衝區完全相同；`paused() == 1`；`set_paused(0)` 後 `tick(16)` 緩衝區改變。
  - `init_resets`：`init(7, 100)`、`set_count(300)`、`init(7, 100)` 後 `count() == 100`。

- [ ] **Step 2: 執行確認失敗**：`cd wasm/boids && cargo test`。

- [ ] **Step 3: 實作 `render.rs` 與 `exports.rs`**，結構照 `wasm/simon/src/exports.rs`：`thread_local` 的 `RefCell<State>`，`State` 含 `Flock`、`paused: bool`、`frame: Vec<u8>`。`build.sh` 把輸出複製到 `resources/wasm/boids.wasm`。

- [ ] **Step 4: 執行確認通過**：`cd wasm/boids && cargo test`，預期全部通過。

- [ ] **Step 5: 建置並確認匯出**：`bash wasm/boids/build.sh`，預期印出 `Wrote resources/wasm/boids.wasm`。

- [ ] **Step 6: Commit**

```bash
git add wasm/boids resources/wasm/boids.wasm
git commit -m "Draw the flock and export it to the browser as wasm"
```

---

### Task 3: 頁面、JS 與首頁入口

**Files:**
- Create: `routes/web/boids.php`（`Route::view('/boids', 'boids')->name('boids');`）
- Modify: `bootstrap/app.php`（在 `simon.php` 旁註冊，仍在 `fallback.php` 之前）
- Create: `resources/views/boids.blade.php`
- Create: `resources/js/boids/game.js`，匯出 `startBoids(canvas)`
- Modify: `resources/js/app.js`（照 simon 區塊加 `canvas[data-boids]` 載入與後備）
- Modify: `resources/views/welcome.blade.php`（連結列加 `['label' => 'Boids 鳥群模擬', 'href' => route('boids'), 'internal' => true]`，放在 Simon Says 之後）
- Create: `tests/Feature/BoidsPageTest.php`
- Modify: `tests/Pest.php`（若 `wasmExports` 已定義在 `SimonPageTest.php`，把它搬到 `tests/Pest.php` 讓兩個測試檔共用，避免重複宣告；搬完 `SimonPageTest.php` 刪掉該函式）

**Interfaces:**
- Consumes: Task 2 的匯出，JS 的 `REQUIRED` 清單為 `memory, init, frame_ptr, tick, pointer, set_count, count, set_weights, set_paused, paused`。
- Blade 的資料屬性：`data-boids`（畫布，`width="640" height="400"`，`tabindex="0"`、`role="application"`、`aria-label` 說明操作）、`data-boids-fallback`、`data-boids-stats`（`aria-live="polite"` 之外的 FPS 顯示，不用 `aria-live` 以免干擾朗讀）、`data-boids-count`（`type="range"`，`min="1"`、`max="4000"`、`step="50"`、`value="1000"`）及其數值顯示、`data-boids-separation`、`data-boids-alignment`、`data-boids-cohesion`（三個 `type="range"`，`min="0"`、`max="200"`、`step="10"`、`value="100"`）、`data-boids-pause` 按鈕（`aria-pressed="false"`，文字「暫停」/「繼續」）、`data-boids-howto` 區塊。
- JS 行為：每影格 `tick` 夾在 0 到 50 毫秒；用 `performance.now()` 量 `tick` 本身耗時，顯示 FPS（每 500 毫秒更新一次，取平均）與「運算 x.x ms」；`pointerdown` 與 `pointermove`（按住時）呼叫 `pointer(x, y, shiftKey ? 2 : 1)`，座標依 `getBoundingClientRect` 換算成 640 x 400，`pointerup`、`pointercancel`、`pointerleave` 呼叫 `pointer(0, 0, 0)`；多指時第二根手指按下視為驅散；空白鍵切換暫停且在 `canvas` 或滑桿有焦點時 `preventDefault`；滑桿變動時呼叫對應匯出；每影格重建 `Uint8ClampedArray` 視圖，因為 wasm 記憶體可能增長。
- Blade 文案：頁面標題「Boids 鳥群模擬」，說明含 `WebAssembly`、`Rust`、`wasm/boids/`；「怎麼玩」說明按住滑鼠或觸控吸引、`Shift` 驅散、空白鍵暫停、滑桿調整。

- [ ] **Step 1: 寫失敗的測試** `tests/Feature/BoidsPageTest.php`：
  - `boids 頁可開啟並含畫布`：`get(route('boids'))` 為 200，看得到 `data-boids`、`width="640"`、`height="400"`、`Boids 鳥群模擬`、`WebAssembly`。
  - `boids wasm 檔存在且為 wasm 且匯出必要函式`：檔案存在，開頭 `"\0asm"`，`wasmExports` 含 `memory, init, frame_ptr, tick, pointer, set_count, count, set_weights, set_paused, paused`。
  - `boids 頁有數量滑桿與三個權重滑桿`：看得到 `data-boids-count`、`max="4000"`、`value="1000"`、`data-boids-separation`、`data-boids-alignment`、`data-boids-cohesion`。
  - `boids 頁有暫停按鈕`：看得到 `data-boids-pause`、`aria-pressed="false"`、`暫停`。
  - `boids 頁說明操作方式`：看得到 `data-boids-howto`、`怎麼玩`、`Shift`、`空白鍵`、`吸引`、`驅散`。
  - `首頁連結列有 Boids 入口`：`get(route('home'))` 看得到 `href="`.route('boids').`"`。
  - 另一檔 `tests/Feature/SimonPageTest.php` 全部仍通過。

- [ ] **Step 2: 執行確認失敗**：`php artisan test --compact tests/Feature/BoidsPageTest.php`，預期因路由不存在而失敗。

- [ ] **Step 3: 實作路由、Blade、JS 與首頁入口**，樣式沿用 `simon.blade.php` 的 `term-card`、`flux:heading`、`flux:text` 與 `<x-home-button />`。後備行為與 Simon 相同：`WebAssembly` 缺失、載入失敗或缺少匯出時，隱藏畫布與控制項，顯示 `data-boids-fallback`。

- [ ] **Step 4: 重新建置前端並執行確認通過**：`npm run build`，然後 `php artisan test --compact tests/Feature/BoidsPageTest.php tests/Feature/SimonPageTest.php tests/Feature/HomePageTest.php`，預期全部通過。

- [ ] **Step 5: 在瀏覽器確認**：啟動本機伺服器開 `/boids`，確認鳥群會動、按住滑鼠會吸引、`Shift` 會驅散、數量滑桿調到 4000 仍順暢、暫停有效、主控台沒有錯誤。

- [ ] **Step 6: 格式與完整測試，然後 Commit**

```bash
vendor/bin/pint --dirty
php artisan test --compact
(cd wasm/boids && cargo test)
git add routes bootstrap resources tests
git commit -m "Add the Boids flock page"
```

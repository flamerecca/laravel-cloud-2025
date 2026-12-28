# ASCII 甜甜圈 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 新增 `/donut` 頁面，一個由 Rust 編成 wasm 計算的 ASCII 旋轉甜甜圈，並在首頁連結列加入入口。

**Architecture:** 照搬 Boids。`wasm/donut/` 是不含依賴的 Rust 專案，`Donut` 是純邏輯，匯出層擁有 80 x 24 字元緩衝區。JS 每個影格呼叫 `tick`，把緩衝區解碼成字串貼到 `<pre>`，轉送拖曳與鍵盤，並顯示 FPS 與每影格運算毫秒數。編好的 `.wasm` 放 `resources/wasm/donut.wasm` 並 commit。

**Tech Stack:** Rust 2021 edition 目標 `wasm32-unknown-unknown`、Vite 的 `?url` 匯入、Blade、Pest。本機 PHP 是 `~/.config/herd-lite/bin/php`。

**Spec:** `docs/superpowers/specs/2026-12-29-donut-wasm-design.md`

## Global Constraints

- 不使用 `wasm-bindgen`，不新增 npm 套件，不新增 Cargo 依賴。
- 緩衝區 80 欄 x 24 列，每列 80 個字元加一個 `\n`，共 1944 位元組，字元表 `.,-~:;=!*#$@`，沒有表面的位置是空白。
- 頁面網址 `/donut`，路由名稱 `donut`，路由檔 `routes/web/donut.php`，在 `bootstrap/app.php` 於 `fallback.php` 之前註冊。
- 頁面文字使用台灣正體中文，中英文之間加半形空格，句中不用括號補充。
- 完成前執行 `vendor/bin/pint --dirty`，最後跑 `php artisan test --compact` 與 `cargo test`。

## Review Focus

- 轉速為 0、負值或極大：夾在 0 到 3 倍，角度保持有限數。
- `dt` 為 0 或極大：夾在 0 到 50 毫秒。
- 拖曳座標為負值、極大值或 NaN：不 panic，角度保持有限數。
- 相同初始狀態與相同步數產生相同畫面。
- 暫停時 `tick` 不改變角度，但緩衝區仍可讀。
- 瀏覽器不支援 WebAssembly、載入失敗或 `.wasm` 過期缺少匯出：頁面顯示文字說明，不丟錯。

---

### Task 1: Donut 純邏輯與匯出

**Files:**
- Create: `wasm/donut/Cargo.toml`、`build.sh`、`README.md`（照 `wasm/boids`，name 改為 `donut`）
- Create: `wasm/donut/src/lib.rs`、`src/donut.rs`、`src/exports.rs`
- Modify: `.gitignore` 加 `/wasm/donut/target`
- Create: `resources/wasm/donut.wasm`（執行 `build.sh` 產生）

**Interfaces:**
- Produces:
  - `donut.rs`：`pub const COLS: usize = 80; pub const ROWS: usize = 24; pub const FRAME_LEN: usize = (COLS + 1) * ROWS;`、`pub struct Donut`、`Donut::new() -> Donut`、`Donut::step(dt_ms: u32)`、`Donut::set_speed(percent: u32)`，夾在 0 到 300、`Donut::drag(dx: f32, dy: f32)`、`Donut::render(&self, out: &mut [u8; FRAME_LEN])`。
  - `exports.rs`：`init()`、`frame_ptr() -> *const u8`、`frame_len() -> u32`、`tick(dt_ms: u32)`、`drag(dx: f32, dy: f32)`、`set_speed(percent: u32)`、`set_paused(on: u32)`、`paused() -> u32`。

- [ ] **Step 1: 寫失敗的 Rust 測試**
  - `frame_has_fixed_shape`：`render` 後每列第 81 個位元組是 `\n`，其餘位元組都在字元表或空白中。
  - `frame_has_a_ring`：畫面中心附近是空白，且至少有數百個非空白字元，也同時出現最亮與較暗的字元。
  - `same_steps_same_frame`：兩個 `Donut` 各 `step(16)` 100 次後畫面逐位元組相等。
  - `speed_is_clamped_and_finite`：`set_speed(u32::MAX)` 後 `step` 不 panic，畫面形狀不變。
  - `drag_with_bad_numbers_is_safe`：`drag(f32::NAN, f32::INFINITY)` 後 `render` 不 panic，形狀不變。
  - `paused_tick_keeps_angles`：匯出層暫停時 `tick(16)` 前後畫面相同。
  - `dt_is_capped`：`step(u32::MAX)` 的畫面與 `step(50)` 相同。
- [ ] **Step 2: 執行 `cargo test --manifest-path wasm/donut/Cargo.toml`，確認因為尚未實作而失敗**
- [ ] **Step 3: 實作 `Donut`**，用經典演算法：環面取樣 theta 與 phi，兩個旋轉角 A、B，深度緩衝取 `1/z` 最大者，亮度取法線與光源的內積對應字元表。
- [ ] **Step 4: 實作 `exports.rs`**，緩衝區用 `thread_local` 的 `RefCell` 保存，配置一次不再改變大小。
- [ ] **Step 5: 執行 `cargo test` 全過，再執行 `wasm/donut/build.sh`，確認 `.wasm` 小於 50 KB**
- [ ] **Step 6: Commit** `Add the donut wasm crate`

### Task 2: 頁面、JS、路由與首頁入口

**Files:**
- Create: `routes/web/donut.php`、`resources/views/donut.blade.php`、`resources/js/donut/game.js`、`tests/Feature/DonutPageTest.php`
- Modify: `bootstrap/app.php`、`resources/js/app.js`、`resources/views/welcome.blade.php`、`tests/Feature/HomePageTest.php` 或 `BoidsPageTest.php` 中既有的首頁連結測試風格

**Interfaces:**
- Consumes: Task 1 的匯出名稱 `memory`、`init`、`frame_ptr`、`frame_len`、`tick`、`drag`、`set_speed`、`set_paused`、`paused`。
- Produces: `export function startDonut(pre: HTMLPreElement): Promise<void>`。

- [ ] **Step 1: 寫失敗的 Pest 測試**，測試名稱與斷言：
  - `donut 頁可開啟並含顯示區`：`/donut` 回 200，含 `data-donut`、`ASCII 甜甜圈`、`WebAssembly`。
  - `donut wasm 檔存在且匯出必要函式`：檔案存在、開頭是 `\0asm`，`wasmExports()` 含上述所有名稱。
  - `donut 頁有轉速滑桿與暫停按鈕`：含 `data-donut-speed`、`data-donut-pause`。
  - `donut 頁有怎麼玩與後備文字`：含 `data-donut-howto`、`data-donut-fallback`、「拖曳」。
  - `首頁連結列有 ASCII 甜甜圈入口`：首頁含 `href="` 加 `route('donut')`，且順序在 Boids 之後。
- [ ] **Step 2: 執行 `php artisan test --filter=Donut`，確認失敗**
- [ ] **Step 3: 建立路由檔並註冊、Blade 頁面**：`<pre data-donut>` 用等寬字型與固定行高，深色底、phosphor 綠字，轉速滑桿 0 到 300 預設 100，暫停按鈕含 `aria-pressed`，狀態列，「怎麼玩」，後備文字。
- [ ] **Step 4: 實作 `game.js`**：載入 `?url` 的 wasm，每影格 `tick`，用 `TextDecoder` 解碼緩衝區貼到 `pre.textContent`，指標拖曳換算成 `drag(dx, dy)`，空白鍵暫停，`dt` 夾在 50 毫秒，狀態列顯示 `F FPS，運算 x ms`。`app.js` 動態匯入，失敗時隱藏 `<pre>` 與控制項並顯示後備文字。
- [ ] **Step 5: 首頁連結列加入「ASCII 甜甜圈」入口**
- [ ] **Step 6: `npm run build`，執行 `vendor/bin/pint --dirty` 與 `php artisan test --compact`，全過後用瀏覽器確認畫面、拖曳與暫停**
- [ ] **Step 7: Commit** `Add the ASCII donut page`

# Simon Says WebAssembly Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 新增 `/simon` 頁面，一個四色按鈕記憶序列遊戲，畫面與遊戲邏輯由 Rust 編成的 wasm 負責，並在首頁連結列加入入口。

**Architecture:** `wasm/simon/` 是不含依賴的 Rust 專案。遊戲核心 `Game` 是純邏輯，可用 `cargo test` 測。匯出層擁有 360 x 360 RGBA 影格緩衝區並繪圖。JS 每個影格呼叫 `tick`，把緩衝區複製到 `<canvas>`，並轉送點擊與鍵盤。編好的 `.wasm` 放在 `resources/wasm/simon.wasm` 並 commit。

**Tech Stack:** Rust 2021 edition 目標 `wasm32-unknown-unknown`、Vite 的 `?url` 匯入、Blade、Pest。本機 PHP 是 `~/.config/herd-lite/bin/php`。

**Spec:** `docs/superpowers/specs/2026-12-17-simon-wasm-design.md`

## Global Constraints

- 不使用 `wasm-bindgen`，不新增 npm 套件，不新增 Cargo 依賴。
- 畫布 360 x 360，終端機配色，黑底 `#151515` 與 phosphor 綠 `#b5e853`。
- 頁面網址 `/simon`，路由名稱 `simon`，路由檔 `routes/web/simon.php`，在 `bootstrap/app.php` 於 `fallback.php` 之前註冊。
- 頁面文字使用台灣正體中文，中英文之間加半形空格，句中不用括號補充。
- 鍵盤 1 到 4 對應四個按鈕，狀態與分數寫入 `aria-live="polite"` 的元素。
- 不做音效、排行榜、伺服器端分數。最高分只存 `localStorage`，所有讀寫包 try/catch。
- 完成前執行 `vendor/bin/pint --dirty`，最後跑 `php artisan test --compact` 與 `cargo test`。

## Review Focus

- 分頁在背景太久後回來：單次 `tick` 最多推進 100 毫秒，玩家不會一回來就逾時。
- 點擊落在按鈕間隙、畫布外或負座標：沒有反應也不會 panic。
- 播放序列時按任何按鈕或點擊都被忽略；遊戲進行中呼叫 `start` 不會重來。
- 相同種子產生相同序列，序列值永遠在 0 到 3；分數顯示上限 999。
- 瀏覽器不支援 WebAssembly、載入失敗，或 `.wasm` 過期缺少匯出函式：頁面顯示文字說明，不丟錯。

---

### Task 1: 遊戲核心邏輯

**Files:**
- Create: `wasm/simon/Cargo.toml`, `wasm/simon/src/lib.rs`, `wasm/simon/src/game.rs`, `.gitignore` 加一行 `/wasm/simon/target`
- Test: `wasm/simon/src/game.rs` 內的 `#[cfg(test)] mod tests`

**Interfaces:**
- Produces: `crate-type = ["cdylib", "rlib"]`，套件名 `simon`。
- Produces in `game.rs`:
  - `pub enum Phase { Idle = 0, Showing = 1, Waiting = 2, GameOver = 3 }`，可轉成 `u32`。
  - `pub enum Hit { Pad(u8), Center }`，`pub fn hit_test(x: i32, y: i32) -> Option<Hit>`。
  - `pub struct Game`，方法 `new(seed: u32)`、`start()`、`tick(dt_ms: u32)`、`press(pad: u8)`、`pointer(x: i32, y: i32)`、`phase() -> Phase`、`score() -> u32`、`lit_pad() -> Option<u8>`、`sequence() -> &[u8]`、`since_input_ms() -> u32`。
- 規則數值：
  - 按鈕 0 左上、1 右上、2 左下、3 右下。每格佔畫布四分之一，內縮 8 像素，即按鈕 0 為 `x 8..176, y 8..176`，其餘依此對稱。中央圓心 `(180, 180)`、半徑 48，優先於按鈕。
  - 亂數 LCG：`state = state * 1664525 + 1013904223`，取 `(state >> 16) & 3`，每回合追加一格。
  - 第 n 回合播放 n 格。每格亮 `max(250, 600 - 30 * (n - 1))` 毫秒，間隔 `max(100, 200 - 10 * (n - 1))` 毫秒，播放前停頓 600 毫秒。
  - 玩家按對一格亮 200 毫秒。整回合按對後 `score += 1`，停頓 800 毫秒進入下一回合播放。
  - 按錯，或等待中超過 3000 毫秒沒有輸入，進入 `GameOver`。`score` 是完成的回合數，上限 999。
  - `tick` 單次最多推進 100 毫秒。`start` 只在 `Idle` 與 `GameOver` 有效，會重設序列但保留種子推進後的狀態。播放中的 `press` 與 `pointer` 被忽略，待機與結束時點中央等同 `start`。

- [ ] **Step 1: 安裝目標並建立專案骨架**。Run: `rustup target add wasm32-unknown-unknown`，這會連網下載。`cargo new --lib` 風格建立 `wasm/simon`，edition 2021，無依賴。
- [ ] **Step 2: 寫失敗的測試**，都放在 `game.rs` 的 tests 模組：
  - `same_seed_gives_same_sequence`：兩個同種子 `Game` 玩 5 回合，`sequence()` 相等；不同種子 `1` 與 `2` 的前 8 格不相等；所有值 `<= 3`。
  - `hit_test_maps_quadrants`：`(90, 90) → Pad(0)`、`(270, 90) → Pad(1)`、`(90, 270) → Pad(2)`、`(270, 270) → Pad(3)`、`(180, 180) → Center`。
  - `hit_test_ignores_gaps_and_outside`：`(4, 4)`、`(180, 100)`、`(-1, 50)`、`(50, -1)`、`(360, 360)`、`(i32::MAX, i32::MIN)` 都回傳 `None`。
  - `showing_replays_sequence_with_timing`：`start()` 後 `tick` 到播放前停頓結束，`lit_pad()` 依序等於 `sequence()` 第 0 格，亮 600 毫秒後熄滅，間隔後進入 `Waiting`。
  - `correct_round_advances_score`：播放完後依序 `press` 正確序列，`score() == 1`、停頓 800 毫秒後 `phase() == Showing`、`sequence().len() == 2`。
  - `wrong_press_ends_game`：播放完後按一個和 `sequence()[0]` 不同的按鈕，`phase() == GameOver`，`score() == 0`。
  - `timeout_ends_game`：`Waiting` 中累計 `tick` 2999 毫秒仍是 `Waiting`，再 1 毫秒變 `GameOver`。
  - `tick_is_capped_per_call`：`Waiting` 中 `tick(60_000)` 之後仍是 `Waiting`。
  - `input_ignored_while_showing`：`Showing` 中 `press(0)` 與 `pointer(90, 90)` 不改變 `phase()` 與 `sequence()`。
  - `start_only_from_idle_or_game_over`：`Waiting` 中呼叫 `start()` 不改變序列；`GameOver` 後 `start()` 回到 `Showing` 且 `score() == 0`。
  - `pointer_center_starts_game`：`Idle` 中 `pointer(180, 180)` 後 `phase() == Showing`。
  - `speed_floors`：第 30 回合以後每格亮燈時間不低於 250 毫秒，間隔不低於 100 毫秒。可用公開或 `pub(crate)` 的 `lit_ms(round)` 與 `gap_ms(round)` 驗證。
  - `score_caps_at_999`：用測試用的建構子把回合數設成 999，再完成一回合，`score() == 999`。
- [ ] **Step 3: 執行確認失敗**。Run: `cd wasm/simon && cargo test`。Expected: 編譯錯誤或測試失敗，`Game` 尚未實作。
- [ ] **Step 4: 實作 `game.rs`** 滿足上述簽章與數值。`Game` 以狀態機加累計毫秒推進，不使用堆疊以外的時間來源。
- [ ] **Step 5: 執行確認通過**，同一指令。Expected: 全部 PASS。
- [ ] **Step 6: Commit** `git add -A && git commit -m "Add the Simon Says game core in Rust"`

### Task 2: 繪圖、wasm 匯出與建置腳本

**Files:**
- Create: `wasm/simon/src/render.rs`, `wasm/simon/src/exports.rs`, `wasm/simon/build.sh`, `wasm/simon/README.md`, `resources/wasm/simon.wasm`
- Modify: `wasm/simon/src/lib.rs`
- Test: `render.rs` 內的 tests 模組

**Interfaces:**
- Consumes: Task 1 的 `Game`、`Phase`、`lit_pad()`、`score()`。
- Produces in `render.rs`: `pub const WIDTH: usize = 360; pub const HEIGHT: usize = 360;`、`pub fn draw(game: &Game, buf: &mut [u8])`，`buf` 長度 `WIDTH * HEIGHT * 4`，RGBA。
- Produces 匯出函式，皆為 `#[no_mangle] pub extern "C"`：`init(seed: u32)`、`frame_ptr() -> *const u8`、`tick(dt_ms: u32)`、`pointer_down(x: i32, y: i32)`、`key_down(pad: u32)`、`start()`、`score() -> u32`、`phase() -> u32`。`tick` 結尾會重繪緩衝區。`key_down` 的 `pad` 為 0 到 3，其他值忽略。
- 繪圖規則：背景 `#151515`。四色按鈕暗色與亮色各一組，亮色在 `lit_pad()` 或玩家按下時使用。中央圓顯示分數，用 5 x 7 點陣字型畫 0 到 9，每個點放大 4 倍，置中，最多三位數。`Idle` 時中央畫「開始」提示符號，即一個實心三角形，`GameOver` 時按鈕整體變暗並在中央保留最終分數。

- [ ] **Step 1: 寫失敗的測試**，放在 `render.rs`：
  - `buffer_has_expected_size_and_opaque_alpha`：`draw` 後長度為 `360 * 360 * 4`，所有像素 alpha 為 255。
  - `background_pixel_is_terminal_color`：座標 `(2, 2)` 的 RGB 為 `(0x15, 0x15, 0x15)`。
  - `lit_pad_is_brighter_than_idle_pad`：同一局面，按鈕 0 亮與不亮時，中心像素 `(90, 90)` 的亮度總和亮的較大，且其他按鈕像素不變。
  - `center_shows_score_digits`：`score = 7` 與 `score = 0` 時中央區域的像素不相同。
  - `game_over_dims_pads`：`GameOver` 時 `(90, 90)` 的亮度小於 `Waiting` 時。
  - `draw_never_panics_for_score_999`：分數 999 時 `draw` 不 panic。
- [ ] **Step 2: 執行確認失敗**。Run: `cd wasm/simon && cargo test`。Expected: FAIL。
- [ ] **Step 3: 實作 `render.rs` 與 `exports.rs`**。匯出層以單一全域 `Game` 與緩衝區，WASM 單執行緒，全域存取方式由實作者決定。`init` 重設遊戲並繪製第一個影格。
- [ ] **Step 4: 執行確認通過**，同一指令。Expected: PASS。
- [ ] **Step 5: 寫 `build.sh`**：`cargo build --release --target wasm32-unknown-unknown` 後複製 `target/wasm32-unknown-unknown/release/simon.wasm` 到 `resources/wasm/simon.wasm`，`set -euo pipefail`，可從任何目錄執行。`Cargo.toml` 的 release 設定使用 `opt-level = "s"`、`lto = true`、`panic = "abort"` 讓檔案變小。README 寫一次性安裝指令與建置指令。
- [ ] **Step 6: 執行建置**。Run: `bash wasm/simon/build.sh && ls -l resources/wasm/simon.wasm`。Expected: 檔案存在，大小小於 100 KB，開頭為 `00 61 73 6d`。
- [ ] **Step 7: Commit** 含 `Cargo.lock` 與 `.wasm`：`git add -A && git commit -m "Render Simon Says in WebAssembly"`

### Task 3: 頁面、JS 膠水與首頁入口

**Files:**
- Create: `routes/web/simon.php`, `resources/views/simon.blade.php`, `resources/js/simon/game.js`
- Modify: `bootstrap/app.php`, `resources/js/app.js`, `resources/views/welcome.blade.php`, `resources/css/app.css`（只有需要時）
- Test: `tests/Feature/SimonPageTest.php`, `tests/Feature/HomePageTest.php`

**Interfaces:**
- Consumes: Task 2 的匯出函式與 `resources/wasm/simon.wasm`。
- Produces: `startSimon(canvas: HTMLCanvasElement): Promise<void>`，從 `resources/js/simon/game.js` 匯出。
- Produces: 頁面含 `<canvas data-simon width="360" height="360">`、`[data-simon-status]`（`aria-live="polite"`）、`[data-simon-score]`、`[data-simon-best]`、`[data-simon-fallback]`（預設隱藏）。
- JS 行為：以 `import wasmUrl from '../../wasm/simon.wasm?url'` 取得網址，`WebAssembly.instantiateStreaming` 失敗時退回 `arrayBuffer`。每個 `requestAnimationFrame` 呼叫 `tick(dt)` 後，用 `new ImageData(new Uint8ClampedArray(memory.buffer, frame_ptr(), 360 * 360 * 4), 360, 360)` 畫到 canvas，每影格重建視圖以避免記憶體成長後失效。點擊座標依 `canvas.width / rect.width` 換算。鍵盤 1 到 4 呼叫 `key_down(0..3)`，Enter 與空白鍵呼叫 `start()`。`phase()` 與 `score()` 變化時更新狀態文字、分數與最高分，最高分以 try/catch 包住 `localStorage`。任何失敗，包含缺少匯出函式，都顯示 `[data-simon-fallback]` 並結束。
- 首頁：在連結列新增「Simon Says」，連到 `route('simon')`。這一筆是站內連結，不加 `target="_blank"`，其他三筆維持不變，因此連結資料新增一個欄位區分站內與站外。

- [ ] **Step 1: 寫失敗的測試**：
  - `SimonPageTest`：`simon 頁可開啟並含遊戲畫布`，斷言 `assertOk`、`assertSee('data-simon', false)`、`assertSee('width="360"', false)`、`assertSee('aria-live="polite"', false)`、`assertSee('Simon Says')`、`assertSee('WebAssembly')`。
  - `simon wasm 檔存在且為 wasm 且含必要匯出`：讀取 `resource_path('wasm/simon.wasm')`，前四位元組為 `"\0asm"`，內容含 `frame_ptr`、`tick`、`pointer_down`、`key_down`、`start`、`score`、`phase`、`init` 這些字串。
  - `HomePageTest` 新增 `首頁連結列有 Simon Says 站內入口`：含 `href="` 加 `route('simon')` 加 `"`，且該連結沒有 `target="_blank"`；原有三個外部連結仍有 `target="_blank"`。
- [ ] **Step 2: 執行確認失敗**。Run: `php artisan test --compact --filter="SimonPageTest|HomePageTest"`。Expected: FAIL，路由與視圖不存在。
- [ ] **Step 3: 實作** 路由檔、`bootstrap/app.php` 註冊、視圖（版型比照課程頁，含 `x-home-button`、標題、說明、畫布、分數與最高分、WebAssembly 說明與原始碼位置 `wasm/simon/`、降級文字）、`app.js` 中偵測 `canvas[data-simon]` 時動態匯入 `./simon/game.js`、`game.js` 本體、首頁連結。
- [ ] **Step 4: 執行確認通過**，同一指令。Expected: PASS。
- [ ] **Step 5: 建置前端**。Run: `npm run build`。Expected: 成功，且輸出含 `simon` 與 `.wasm` 資源檔。
- [ ] **Step 6: 用瀏覽器實際玩一回合**。啟動 `php artisan serve` 後開 `/simon`，截圖確認畫面，按「開始」確認序列播放、點擊與鍵盤皆有反應，按錯會結束並顯示分數，重新整理後最高分仍在。無法操作時明說未驗證的部分。
- [ ] **Step 7: 跑 Pint 與完整測試**。Run: `vendor/bin/pint --dirty && php artisan test --compact && (cd wasm/simon && cargo test)`。Expected: 全部通過。
- [ ] **Step 8: Commit** `git add -A && git commit -m "Add the Simon Says page and home link"`

---

## Self-Review

- **Spec coverage**：Rust 專案與無依賴、匯出函式八個、影格緩衝區、規則與數值、`/simon` 與路由檔、首頁入口、`localStorage` 最高分、無障礙屬性、不支援時降級、建置腳本與 `.wasm` commit、`cargo test` 與 Pest 測試，皆有對應 Task。
- **Type consistency**：匯出函式名稱與簽章在 Task 2 定義，Task 3 的 JS 與 `.wasm` 內容測試使用同一組名稱。`Game` 的方法在 Task 1 定義，Task 2 只使用其中的 `lit_pad`、`score`、`phase`。
- **Review Focus**：背景分頁由 `tick_is_capped_per_call` 涵蓋，間隙與負座標由 `hit_test_ignores_gaps_and_outside`，播放中輸入由 `input_ignored_while_showing` 與 `start_only_from_idle_or_game_over`，種子與上限由 `same_seed_gives_same_sequence` 與 `score_caps_at_999`，降級與過期 `.wasm` 由 Pest 的匯出字串檢查與 JS 的 try/catch 涵蓋。降級的 JS 路徑沒有自動化測試，Task 3 Step 6 以手動方式驗證。
- **Proportion**：計畫給簽章、數值與測試斷言，不寫函式本體。

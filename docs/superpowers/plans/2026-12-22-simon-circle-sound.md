# Simon Says 圓盤造型與聲音 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 把 Simon Says 的畫面改成圓盤加四分之一圓按鈕，並新增可開關的聲音。

**Architecture:** 按鈕的形狀只在 `hit_test` 定義一次，繪圖逐像素呼叫它決定顏色，點擊判定與畫面因此不會不一致。wasm 多匯出 `lit_pad()`，JS 每個影格比對它並用 Web Audio 現場合成音調。聲音模組獨立成 `sound.js`，關閉時不建立任何音訊節點。

**Tech Stack:** Rust 編成 `wasm32-unknown-unknown`、Web Audio API、Blade、Pest。本機 PHP 是 `~/.config/herd-lite/bin/php`。

**Spec:** `docs/superpowers/specs/2026-12-22-simon-circle-sound-design.md`，延伸 `docs/superpowers/specs/2026-12-17-simon-wasm-design.md`

## Global Constraints

- 不新增 Cargo 依賴、不新增 npm 套件、不使用音檔。
- 畫布 360 x 360，圓心 `(180, 180)`，配色沿用 `#151515` 背景與 phosphor 綠 `#b5e853`。
- 圓盤半徑 176，按鈕半徑範圍 52 到 164，中央圓半徑 48，十字分隔線寬 8，按鈕編號 0 左上、1 右上、2 左下、3 右下。
- 音高：0 為 415 Hz、1 為 310 Hz、2 為 252 Hz、3 為 209 Hz，正弦波，音量 0.15。遊戲結束為 150 Hz 鋸齒波約 0.4 秒。
- 聲音預設關閉，狀態存 `localStorage` 的 `simon-sound`，所有讀寫包 try/catch。
- 頁面文字使用台灣正體中文，中英文之間加半形空格，句中不用括號補充。
- 修改 Rust 後執行 `bash wasm/simon/build.sh` 並把 `resources/wasm/simon.wasm` 一起 commit。
- 完成前執行 `vendor/bin/pint --dirty`，最後跑 `php artisan test --compact` 與 `cd wasm/simon && cargo test`。

## Review Focus

- 聲音關閉時，整局遊戲都不會建立 `AudioContext`，也不會建立振盪器。
- 分頁被隱藏時 `requestAnimationFrame` 會暫停，正在播的音調不可卡住。
- 點擊十字分隔線、中央圓外緣的細環、圓盤外緣環、圓盤以外與畫布角落，都沒有反應，也不會開始遊戲。
- 儲存的聲音狀態是開，但尚未有任何使用者操作：不丟錯、不建立 `AudioContext`，按鈕顯示為開，第一次操作後才開始發聲。
- 瀏覽器沒有 `AudioContext`，或 `.wasm` 過期缺少 `lit_pad`：遊戲仍可玩或顯示降級說明，不丟錯，聲音按鈕隱藏或停用。

---

### Task 1: 圓盤造型的判定與繪圖

**Files:**
- Modify: `wasm/simon/src/game.rs`, `wasm/simon/src/render.rs`
- Test: 兩個檔案各自的 `tests` 模組

**Interfaces:**
- Produces: `hit_test(x: i32, y: i32) -> Option<Hit>` 新規則，以圓心距離 `r` 與位移 `dx = x - 180`、`dy = y - 180` 判定：
  - `r <= 48` 為 `Center`，優先於其他。
  - `r < 52` 或 `r > 164` 為 `None`。
  - `dx` 或 `dy` 落在 `-4..4`，即十字分隔線，為 `None`。
  - 其餘依象限回傳 `Pad(0..=3)`：`dy < 0` 為上排，`dx < 0` 為左欄，編號 `上排 0、下排 2，加上左欄 0、右欄 1`。
  - 座標以 `i64` 計算，極端值不可溢位。
- Produces: `render::draw` 新畫面：背景 `#151515`，圓盤以半徑 176 填 `#1c1c1c`，半徑 174 到 176 的環用 phosphor 綠的 60% 亮度，其上每個像素若 `hit_test` 回傳 `Pad(p)` 就填該按鈕的暗色或亮色，最後畫中央圓與分數，規則與先前相同。迴圈範圍限制在 `4..356` 內以控制成本。
- 移除 `PAD_ORIGINS` 與 `PAD_SIZE`。

- [ ] **Step 1: 寫失敗的測試**
  - `game.rs`：`hit_test_follows_the_disc_shape`，斷言：`(70, 70) → Pad(0)`、`(60, 60) → None`、`(295, 295) → Pad(3)`、`(296, 296) → None`、`(100, 180) → None`、`(100, 183) → None`、`(100, 184) → Pad(2)`、`(100, 175) → Pad(0)`、`(213, 213) → Center`、`(214, 214) → None`、`(219, 219) → Pad(3)`、`(200, 180) → Center`、`(180, 20) → None`、`(20, 20) → None`。
  - `render.rs`：
    - `disc_corner_is_background`：`(10, 10)` 的 RGB 為 `(0x15, 0x15, 0x15)`。
    - `rim_is_tinted_phosphor`：`(180, 5)` 的綠色分量大於紅色分量，也大於藍色分量，且亮度大於背景。
    - `cross_gap_shows_the_disc_body`：`(178, 100)` 與 `(100, 178)` 的 RGB 為 `(0x1c, 0x1c, 0x1c)`。
    - `lit_pad_uses_the_exact_pad_color`：找到第一格為 0 的種子，亮燈時 `(90, 90)` 的 RGB 等於按鈕 0 的亮色 `(60, 220, 110)`。
  - 既有的 `hit_test_maps_quadrants`、`hit_test_ignores_gaps_and_outside` 與其他繪圖測試維持不動。
- [ ] **Step 2: 執行確認失敗**。Run: `cd wasm/simon && cargo test`。Expected: 新測試 FAIL，舊的方形判定仍在。
- [ ] **Step 3: 實作** `hit_test` 與 `draw`，註解寫明按鈕形狀只在 `hit_test` 定義。
- [ ] **Step 4: 執行確認通過**，同一指令。Expected: 全部 PASS。
- [ ] **Step 5: Commit** 連同新的 spec 與此計畫：`git add -A && git commit -m "Draw Simon Says as a round disc with quarter-circle pads"`

### Task 2: 匯出 lit_pad 並重新編譯

**Files:**
- Modify: `wasm/simon/src/exports.rs`, `resources/wasm/simon.wasm`, `tests/Feature/SimonPageTest.php`

**Interfaces:**
- Consumes: Task 1 的 `Game::lit_pad()`。
- Produces: `#[no_mangle] pub extern "C" fn lit_pad() -> i32`，亮的按鈕為 0 到 3，沒有則 -1。Task 3 的 JS 會呼叫它。

- [ ] **Step 1: 寫失敗的測試**
  - `exports.rs`：`lit_pad_follows_the_game`，`init(7)` 後 `lit_pad() == -1`；`start()` 後 `lit_pad() == -1`；`tick(100)` 六次後 `0 <= lit_pad() <= 3`；再六次後 `lit_pad() == -1` 且 `phase() == 2`。
  - `SimonPageTest.php`：把匯出檢查的名稱清單加上 `lit_pad`。
- [ ] **Step 2: 執行確認失敗**。Run: `cd wasm/simon && cargo test` 與 `php artisan test --compact --filter=SimonPageTest`。Expected: 兩者都 FAIL，函式與匯出尚不存在。
- [ ] **Step 3: 實作** `lit_pad` 匯出，執行 `bash wasm/simon/build.sh`。
- [ ] **Step 4: 執行確認通過**，同兩個指令。Expected: PASS。再用 Node 載入新 `.wasm` 確認匯出含 `lit_pad`、沒有任何匯入。
- [ ] **Step 5: Commit** `git add -A && git commit -m "Export lit_pad from the Simon Says module"`

### Task 3: 聲音模組、開關與頁面

**Files:**
- Create: `resources/js/simon/sound.js`
- Modify: `resources/js/simon/game.js`, `resources/views/simon.blade.php`, `tests/Feature/SimonPageTest.php`

**Interfaces:**
- Consumes: Task 2 的 `lit_pad()`。
- Produces in `sound.js`: `createSound()` 回傳物件，方法如下，全部不丟錯，沒有 `AudioContext` 時皆為無作用：
  - `supported: boolean`，瀏覽器是否有 `AudioContext`。
  - `setEnabled(on: boolean)`：記錄狀態；關閉時停掉正在播的音調並暫停 context，不建立任何節點。
  - `unlock()`：在使用者操作的事件處理中呼叫；只有開啟狀態且尚無 context 時才建立，已建立則 `resume()`。
  - `setPad(pad: number)`：`0..=3` 開始對應音調，`-1` 淡出停止；開啟狀態且已有 context 才有作用。
  - `playOver()`：播放遊戲結束低音，同樣只在開啟且已有 context 時有作用。
- Produces 頁面元素：`<button type="button" data-simon-sound aria-pressed="false">聲音：關</button>`，開啟時 `aria-pressed="true"` 且文字為「聲音：開」。
- `game.js` 行為：
  - `REQUIRED` 加上 `lit_pad`。
  - 初始狀態讀 `localStorage` 的 `simon-sound`，值為 `on` 才開；按鈕點擊切換、寫回儲存、呼叫 `unlock()`。
  - 每個影格取 `lit_pad()`，與上一次不同時呼叫 `setPad`；`sync` 偵測到進入 GAME_OVER 時呼叫 `playOver()`。
  - 在 `pointerdown`、`keydown` 與按鈕點擊中呼叫 `unlock()`。
  - 監聽 `visibilitychange`，分頁被隱藏時 `setPad(-1)`，回到前景時重設「上一次的亮燈值」，下一個影格會重新比對。
  - 沒有 `AudioContext`，或載入失敗進入降級時，隱藏聲音按鈕。

- [ ] **Step 1: 寫失敗的測試**：`SimonPageTest.php` 新增 `simon 頁有預設關閉的聲音開關`，斷言頁面含 `data-simon-sound`、`aria-pressed="false"`、`聲音：關`。
- [ ] **Step 2: 執行確認失敗**。Run: `php artisan test --compact --filter=SimonPageTest`。Expected: FAIL。
- [ ] **Step 3: 實作** `sound.js`、頁面按鈕、`game.js` 的接線。按鈕樣式沿用頁面的終端機風格。
- [ ] **Step 4: 執行確認通過**，同一指令。Expected: PASS。再執行 `npm run build`，Expected: 成功。
- [ ] **Step 5: 用瀏覽器驗證**。啟動 `php artisan serve`，並在導覽時以 `initScript` 包住 `AudioContext`、`createOscillator` 與 `createGain`，各自計數：
  - 聲音關閉，完整玩一回合加按錯：`AudioContext` 建立數為 0。
  - 切到開，重新整理後按鈕仍是開、`aria-pressed="true"`，操作前建立數為 0。
  - 開啟後玩一回合：振盪器建立數大於等於亮燈次數，遊戲結束後再多一個。
  - 切換分頁隱藏事件後，沒有卡住的音調。
  - 截圖確認圓盤畫面。點擊十字線、中央圓外緣細環、圓盤外緣與角落，遊戲都沒有反應。
  - 實際聽到的音色無法驗證，要明說。
- [ ] **Step 6: 跑 Pint 與完整測試**。Run: `vendor/bin/pint --dirty && php artisan test --compact && (cd wasm/simon && cargo test)`。Expected: 全部通過。
- [ ] **Step 7: Commit** `git add -A && git commit -m "Add a sound toggle to Simon Says"`

---

## Self-Review

- **Spec coverage**：圓盤與按鈕形狀、十字分隔線、`hit_test` 規則表、`lit_pad` 匯出、開關按鈕與預設關閉、`localStorage`、延後建立 `AudioContext`、音高與低音、聲音關閉不建立節點、各項測試，皆有對應 Task。
- **Type consistency**：`lit_pad` 的簽章與 `-1` 語意在 Task 2 定義，Task 3 直接使用。`hit_test` 的數值在 Task 1 一次定義，繪圖呼叫它，Spec 的判定表與繪圖不會分歧。
- **Review Focus**：聲音關閉不建立節點、背景分頁、點擊無反應區域、儲存狀態在無操作時、缺少 `AudioContext` 或過期 `.wasm`，分別落在 Task 3 的瀏覽器驗證、`visibilitychange`、Task 1 的 `hit_test_follows_the_disc_shape`、`unlock()` 規則與 `REQUIRED` 檢查。JS 沒有自動化測試，所以以瀏覽器驗證補上。
- **Proportion**：計畫給簽章、數值與斷言，不寫函式本體。

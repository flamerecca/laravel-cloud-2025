# Simon Says 音量調整 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 在 Simon Says 加一個音量滑桿，音量存在瀏覽器並即時作用在所有音調。

**Architecture:** `sound.js` 新增總音量節點，所有音調都連到它。`game.js` 負責讀寫儲存並把滑桿接到 `setVolume`。按鈕與滑桿放進同一個容器，降級時一起隱藏。

**Tech Stack:** Web Audio API、Blade、Pest。本機 PHP 是 `~/.config/herd-lite/bin/php`。

**Spec:** `docs/superpowers/specs/2026-12-22-simon-volume-design.md`，延伸 `docs/superpowers/specs/2026-12-22-simon-circle-sound-design.md`

## Global Constraints

- 不新增 npm 套件、不改 wasm、不重新編譯 `.wasm`。
- 滑桿範圍 0 到 100、每次 5、預設 50；總音量 = 滑桿值除以 50；儲存鍵 `simon-volume`，所有讀寫包 try/catch，值不是 0 到 100 的整數時用 50。
- 聲音關閉時完全不建立音訊節點，滑桿停用。
- 頁面文字使用台灣正體中文，中英文之間加半形空格，句中不用括號補充。
- 完成前執行 `vendor/bin/pint --dirty`，最後跑 `php artisan test --compact` 與 `npm run build`。

## Review Focus

- 聲音關閉時整局不建立任何音訊節點，滑桿為停用，且停用時無法改動儲存的音量。
- 在 `AudioContext` 建立之前就設定的音量，建立總音量節點時要套用，不會回到預設。
- 儲存的音量是 `abc`、`150`、`-5`、`33.3` 或空字串時用 50，不丟錯。
- 滑桿取得焦點後，數字鍵 1 到 4 仍要能玩遊戲；原本的鍵盤處理會因為目標是 input 而忽略它們。
- 沒有 Web Audio 或進入降級時，滑桿與按鈕一起隱藏，不丟錯。
- 用滑鼠點過「聲音」按鈕後按 Enter：要開始遊戲，聲音設定不可被切換。

---

### Task 1: 音量滑桿

**Files:**
- Modify: `resources/js/simon/sound.js`, `resources/js/simon/game.js`, `resources/js/app.js`, `resources/views/simon.blade.php`
- Test: `tests/Feature/SimonPageTest.php`

**Interfaces:**
- Produces in `sound.js`: `setVolume(percent: number): void`，把值限制成 0 到 100 的整數後記下；總音量節點已存在時用 `setTargetAtTime(percent / 50, context.currentTime, 0.01)` 套用。總音量節點在 `unlock()` 建立 `AudioContext` 之後立即建立，初始值為已記下的 `percent / 50`，所有音調改連到它而不是 `context.destination`。預設記下的音量為 50。
- Produces 頁面元素：容器 `data-simon-sound-controls` 內含既有的 `[data-simon-sound]` 按鈕，加上 `<input type="range" data-simon-volume min="0" max="100" step="5" value="50" disabled aria-label="音量">` 與顯示數值的 `[data-simon-volume-value]`。
- `game.js` 行為：
  - 啟動時讀取 `simon-volume`，不合法就用 50，呼叫 `sound.setVolume`，並設定滑桿的值與數值文字。
  - 滑桿的 `input` 事件呼叫 `setVolume`、寫回儲存、更新數值文字。
  - 滑桿的 `disabled` 等於「聲音是關」，在 `renderSoundButton` 一併更新。
  - 隱藏按鈕的三個地方，即 `game.js` 的 `showFallback`、不支援 Web Audio 的分支，以及 `app.js` 的載入失敗分支，改成隱藏 `[data-simon-sound-controls]` 容器。
  - 鍵盤處理的忽略條件由 `input, textarea, select` 改成 `input:not([type="range"]), textarea, select`，讓取得焦點的滑桿不會吃掉數字鍵。
  - 修正上一輪審查的 Important 問題：用滑鼠點過「聲音」按鈕後，按鈕保有焦點，之後按 Enter 或空白鍵會切換聲音，而不是開始遊戲。按鈕的點擊處理在 `event.detail > 0`，即滑鼠或觸控點擊時，呼叫 `canvas.focus()` 把焦點還給畫布。鍵盤操作的使用者不受影響，仍可用 Enter 或空白鍵切換。

- [ ] **Step 1: 寫失敗的測試**：`SimonPageTest.php` 新增 `simon 頁有預設停用的音量滑桿`，斷言頁面含 `data-simon-sound-controls`、`data-simon-volume`、`type="range"`、`min="0"`、`max="100"`、`step="5"`、`value="50"`、`disabled`、`音量`。
- [ ] **Step 2: 執行確認失敗**。Run: `php artisan test --compact --filter=SimonPageTest`。Expected: FAIL，頁面還沒有滑桿。
- [ ] **Step 3: 實作** 頁面容器與滑桿、`sound.js` 的總音量節點與 `setVolume`、`game.js` 的讀寫與接線、`app.js` 的隱藏目標。滑桿樣式沿用頁面的終端機風格，可用 `accent-phosphor`。
- [ ] **Step 4: 執行確認通過**，同一指令。再執行 `npm run build`。Expected: PASS 且建置成功。
- [ ] **Step 5: 用瀏覽器驗證**。啟動 `php artisan serve`，導覽時以 `initScript` 包住 `AudioContext`、`createGain`，並記錄 `AudioParam.prototype.setTargetAtTime` 的目標值：
  - 聲音關閉：滑桿為停用，完整玩一回合，音訊節點建立數為 0。
  - 切到開：滑桿啟用。把滑桿設成 0、50、100 並觸發 `input` 事件，總音量的目標值依序是 0、1、2，數值文字同步更新。
  - 重新整理後滑桿與儲存的音量保留；在 `AudioContext` 建立前就載入儲存的音量 100，第一次操作後建立的總音量節點初始值是 2。
  - 把 `localStorage` 的 `simon-volume` 分別設成 `abc`、`150`、`-5`、`33.3`、空字串，重新整理後滑桿都是 50，沒有錯誤。
  - 讓滑桿取得焦點，在 Waiting 階段從滑桿元素送出數字鍵，確認遊戲有反應。
  - 先在修改前的程式上重現 Enter 問題：用 `press_key` 送出真實按鍵，在以滑鼠點擊按鈕開啟聲音之後按 Enter，確認聲音被切回關閉且遊戲沒有開始；修改後同樣操作應是遊戲開始、聲音維持開啟。
  - 刪除 `AudioContext` 後載入，按鈕與滑桿都被隱藏，遊戲仍可玩。
  - 截圖確認版面。實際音量大小無法聽到，要明說。
- [ ] **Step 6: 跑 Pint 與完整測試**。Run: `vendor/bin/pint --dirty && php artisan test --compact`。Expected: 全部通過。
- [ ] **Step 7: Commit** 含兩份新文件：`git add -A && git commit -m "Add a volume slider to Simon Says"`

---

## Self-Review

- **Spec coverage**：滑桿規格、停用規則、儲存與驗證、總音量節點與換算、延後建立、降級隱藏、鍵盤焦點、測試與驗證項目，皆落在 Task 1。
- **Type consistency**：`setVolume`、`data-simon-volume`、`data-simon-sound-controls`、`simon-volume` 在介面、步驟與驗證中使用同一組名稱。
- **Review Focus**：五項分別落在 Step 5 的驗證項目與鍵盤處理的修改。
- **Proportion**：只有一個 Task，因為這個功能是同一個交付物，拆開沒有各自可測的價值。JS 沒有自動化測試，所以用瀏覽器驗證補上。

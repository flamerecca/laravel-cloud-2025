# Simon Says 遊戲頁面設計

> 後續變更：圓盤造型與聲音見 `2026-12-22-simon-circle-sound-design.md`，音量調整見 `2026-12-22-simon-volume-design.md`。下方的「不做音效」與匯出函式表是最初版本，已被這兩份取代。

## 目的

在首頁展示 WebAssembly：一個四色按鈕記憶序列遊戲，畫面與遊戲邏輯都由 Rust 編譯成的 wasm 負責。

## 範圍

要做：

- 公開頁面 `/simon`，沿用首頁的終端機風格，黑底加 phosphor 綠。
- 首頁連結列新增「Simon Says」入口。
- Rust 專案 `wasm/simon/`，編成 `wasm32-unknown-unknown`，不使用 `wasm-bindgen`，不新增依賴。
- 最高分存在瀏覽器的 `localStorage`。

不做：音效（後來改為要做）、排行榜、伺服器端分數、多人模式、行動裝置的震動回饋。

## 方案比較

| 方案 | 優點 | 代價 |
| :--- | :--- | :--- |
| **A. Rust 加 wasm 影格緩衝區，已選定** | 工具最少，邏輯可用 `cargo test` 測，部署不需要 Rust | 文字要自己畫，只畫數字 |
| B. `wasm-bindgen` 加 `web-sys` | 繪圖寫起來方便 | 要裝 `wasm-pack`，像 JS 在遙控 Rust，展示效果差 |
| C. AssemblyScript 或 WAT | 無 | 新增 npm 套件，與 Laravel Rust demo 無關聯 |

## 架構

wasm 擁有一塊 RGBA 影格緩衝區，大小 360 x 360。每個影格 JS 呼叫 `tick`，再把緩衝區複製成 `ImageData` 畫到 `<canvas>`。

wasm 匯出的函式：

| 函式 | 用途 |
| :--- | :--- |
| `init(seed: u32)` | 重設遊戲並設定亂數種子 |
| `frame_ptr() -> *const u8` | 影格緩衝區位址 |
| `tick(dt_ms: u32)` | 推進計時、狀態與重繪 |
| `pointer_down(x: i32, y: i32)` | 點擊座標，由 JS 換算成畫布座標 |
| `key_down(pad: u32)` | 鍵盤 1 到 4 對應四個按鈕 |
| `start()` | 開始或重新開始 |
| `score() -> u32` | 目前回合數，供 JS 更新 `aria-live` 文字與最高分 |
| `phase() -> u32` | 0 待機，1 播放序列，2 等待玩家，3 結束 |
| `lit_pad() -> i32` | 後來新增：目前亮起的按鈕 0 到 3，沒有則為 -1，供 JS 合成聲音 |

遊戲規則：

- 序列由 LCG 亂數產生，每回合加一格。
- 播放速度隨回合數加快，並設下限。
- 玩家按錯或超過 3 秒沒按，進入結束狀態，顯示最終分數。
- 按下 `start` 或點中央圓形開始。

JS 檔 `resources/js/simon/game.js`，在 `resources/js/app.js` 偵測到 `canvas[data-simon]` 時動態載入，與 lidar 的做法一致。`.wasm` 放在 `resources/wasm/simon.wasm`，用 Vite 的 `?url` 取得雜湊後的網址。

## 頁面

由上而下：標題「Simon Says」與一句話說明，畫布，分數與最高分，簡短的「這個畫面由 WebAssembly 繪製」說明與原始碼位置。

- 路由：`routes/web/simon.php`，名稱 `simon`，在 `bootstrap/app.php` 於 `fallback.php` 之前註冊。
- 無障礙：畫布加 `role="application"` 與說明文字，狀態與分數寫入 `aria-live="polite"` 的元素，鍵盤 1 到 4 可玩。
- 瀏覽器不支援 WebAssembly 時，顯示文字說明，不報錯。

## 建置與部署

- 一次性：`rustup target add wasm32-unknown-unknown`。
- `wasm/simon/build.sh` 執行 `cargo build --release --target wasm32-unknown-unknown`，並把結果複製到 `resources/wasm/simon.wasm`。
- 編好的 `.wasm` 一併 commit，Laravel Cloud 只需要 `vite build`。

## 測試

- `cargo test`：序列可重現，按對進下一回合，按錯結束，逾時結束，座標對應到正確按鈕。
- Pest：`/simon` 可開啟並含 `data-simon` 畫布，首頁有入口連結，`resources/wasm/simon.wasm` 存在且開頭為 wasm 魔術數字。
- 畫面無法由 Pest 驗證，我會用瀏覽器截圖檢查，若無法截圖會明說未驗證。

## 留給實作者決定

按鈕配色與高亮樣式，點陣字型細節，播放速度曲線。

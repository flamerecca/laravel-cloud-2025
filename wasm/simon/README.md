# Simon Says in WebAssembly

這個 Rust 專案編成 WebAssembly，負責 `/simon` 頁面的遊戲邏輯與畫面。

- `src/game.rs`：遊戲核心，純邏輯，可用 `cargo test` 測。
- `src/render.rs`：把畫面畫進 360 x 360 的 RGBA 緩衝區。
- `src/exports.rs`：瀏覽器呼叫的 C 介面。JS 把緩衝區搬到 canvas 並轉送輸入，聲音與音量由 `resources/js/simon/sound.js` 用 Web Audio 合成，wasm 只透過 `lit_pad()` 告訴 JS 哪個按鈕亮著。

## 建置

一次性安裝編譯目標：

```bash
rustup target add wasm32-unknown-unknown
```

之後每次修改 Rust 程式碼：

```bash
bash wasm/simon/build.sh
```

編好的檔案會放在 `resources/wasm/simon.wasm` 並一起 commit，Laravel Cloud 上不需要 Rust。

## 測試

```bash
cd wasm/simon && cargo test
```

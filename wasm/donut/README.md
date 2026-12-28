# ASCII donut in WebAssembly

這個 Rust 專案編成 WebAssembly，負責 `/donut` 頁面的 ASCII 甜甜圈運算。

- `src/donut.rs`：核心，純邏輯，可用 `cargo test` 測。環面取樣、旋轉、深度緩衝與亮度字元。
- `src/exports.rs`：瀏覽器呼叫的 C 介面。JS 把緩衝區解碼成文字貼到 `<pre>`，並轉送拖曳與轉速設定。

## 建置

一次性安裝編譯目標：

```bash
rustup target add wasm32-unknown-unknown
```

之後每次修改 Rust 程式碼：

```bash
bash wasm/donut/build.sh
```

編好的 `resources/wasm/donut.wasm` 會一起 commit。

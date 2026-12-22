# Boids in WebAssembly

這個 Rust 專案編成 WebAssembly，負責 `/boids` 頁面的鳥群運算與畫面。

- `src/flock.rs`：鳥群核心，純邏輯，可用 `cargo test` 測。用格子分區，每隻鳥只和鄰近格子比對。
- `src/render.rs`：把鳥畫進 640 x 400 的 RGBA 緩衝區。
- `src/exports.rs`：瀏覽器呼叫的 C 介面。JS 把緩衝區搬到 canvas 並轉送指標與滑桿設定。

## 建置

一次性安裝編譯目標：

```bash
rustup target add wasm32-unknown-unknown
```

之後每次修改 Rust 程式碼：

```bash
bash wasm/boids/build.sh
```

編好的檔案會放在 `resources/wasm/boids.wasm` 並一起 commit，Laravel Cloud 上不需要 Rust。

## 測試

```bash
cd wasm/boids && cargo test
```

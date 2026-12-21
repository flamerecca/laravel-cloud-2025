#!/usr/bin/env bash
# Builds the Simon Says wasm module and copies it where Vite picks it up.
set -euo pipefail

crate_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
repo_root="$(cd "$crate_dir/../.." && pwd)"

cargo build --release --target wasm32-unknown-unknown --manifest-path "$crate_dir/Cargo.toml"

mkdir -p "$repo_root/resources/wasm"
cp "$crate_dir/target/wasm32-unknown-unknown/release/simon.wasm" "$repo_root/resources/wasm/simon.wasm"
echo "Wrote resources/wasm/simon.wasm ($(wc -c < "$repo_root/resources/wasm/simon.wasm") bytes)"

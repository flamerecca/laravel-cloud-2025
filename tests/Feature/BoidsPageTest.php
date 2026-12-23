<?php

test('boids 頁可開啟並含畫布', function () {
    $this->get(route('boids'))
        ->assertOk()
        ->assertSee('data-boids', false)
        ->assertSee('width="640"', false)
        ->assertSee('height="400"', false)
        ->assertSee('Boids 鳥群模擬')
        ->assertSee('WebAssembly');
});

test('boids wasm 檔存在且為 wasm 且匯出必要函式', function () {
    $path = resource_path('wasm/boids.wasm');

    expect($path)->toBeFile();

    $binary = file_get_contents($path);

    expect(substr($binary, 0, 4))->toBe("\0asm")
        ->and(wasmExports($binary))->toContain(
            'memory', 'init', 'frame_ptr', 'tick', 'pointer', 'set_count', 'count', 'set_weights', 'set_paused', 'paused',
        );
});

test('boids 頁有數量滑桿與三個權重滑桿', function () {
    $this->get(route('boids'))
        ->assertOk()
        ->assertSee('data-boids-count', false)
        ->assertSee('max="10000"', false)
        ->assertSee('value="1000"', false)
        ->assertSee('data-boids-separation', false)
        ->assertSee('data-boids-alignment', false)
        ->assertSee('data-boids-cohesion', false);
});

test('boids 頁有暫停按鈕', function () {
    $this->get(route('boids'))
        ->assertOk()
        ->assertSee('data-boids-pause', false)
        ->assertSee('aria-pressed="false"', false)
        ->assertSee('暫停');
});

test('boids 頁說明操作方式', function () {
    $this->get(route('boids'))
        ->assertOk()
        ->assertSee('data-boids-howto', false)
        ->assertSee('怎麼玩')
        ->assertSee('Shift')
        ->assertSee('空白鍵')
        ->assertSee('吸引')
        ->assertSee('驅散');
});

test('首頁連結列有 Boids 入口', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('boids').'"', false);
});

test('boids 頁說明滑鼠移過畫面時鳥群會閃避', function () {
    $this->get(route('boids'))
        ->assertOk()
        ->assertSee('滑鼠移過畫面，鳥群會閃避')
        ->assertSee('aria-label="Boids 鳥群模擬畫面。滑鼠移過畫面，鳥群會閃避', false);
});

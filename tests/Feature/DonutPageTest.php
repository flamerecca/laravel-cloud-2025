<?php

test('donut 頁可開啟並含顯示區', function () {
    $this->get(route('donut'))
        ->assertOk()
        ->assertSee('data-donut', false)
        ->assertSee('ASCII 甜甜圈')
        ->assertSee('WebAssembly');
});

test('donut wasm 檔存在且為 wasm 且匯出必要函式', function () {
    $path = resource_path('wasm/donut.wasm');

    expect($path)->toBeFile();

    $binary = file_get_contents($path);

    expect(substr($binary, 0, 4))->toBe("\0asm")
        ->and(wasmExports($binary))->toContain(
            'memory', 'init', 'frame_ptr', 'frame_len', 'tick', 'drag', 'set_speed', 'set_paused', 'paused',
        );
});

test('donut 頁有轉速滑桿與暫停按鈕', function () {
    $this->get(route('donut'))
        ->assertOk()
        ->assertSee('data-donut-speed', false)
        ->assertSee('max="300"', false)
        ->assertSee('value="100"', false)
        ->assertSee('data-donut-pause', false)
        ->assertSee('aria-pressed="false"', false)
        ->assertSee('暫停');
});

test('donut 頁說明操作方式並有後備文字', function () {
    $this->get(route('donut'))
        ->assertOk()
        ->assertSee('data-donut-howto', false)
        ->assertSee('怎麼玩')
        ->assertSee('拖曳')
        ->assertSee('空白鍵')
        ->assertSee('data-donut-fallback', false);
});

test('首頁連結列在 Boids 之後有 ASCII 甜甜圈入口', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('donut').'"', false)
        ->assertSeeInOrder(['Boids 鳥群模擬', 'ASCII 甜甜圈']);
});

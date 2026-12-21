<?php

test('simon 頁可開啟並含遊戲畫布', function () {
    $this->get(route('simon'))
        ->assertOk()
        ->assertSee('data-simon', false)
        ->assertSee('width="360"', false)
        ->assertSee('aria-live="polite"', false)
        ->assertSee('Simon Says')
        ->assertSee('WebAssembly');
});

test('simon wasm 檔存在且為 wasm 且含必要匯出', function () {
    $path = resource_path('wasm/simon.wasm');

    expect($path)->toBeFile();

    $binary = file_get_contents($path);

    expect(substr($binary, 0, 4))->toBe("\0asm");

    foreach (['frame_ptr', 'tick', 'pointer_down', 'key_down', 'start', 'score', 'phase', 'init'] as $export) {
        expect($binary)->toContain($export);
    }
});

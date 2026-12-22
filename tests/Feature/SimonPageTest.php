<?php

/**
 * Reads the names in a WebAssembly module's export section, so a stale module that
 * merely contains a name somewhere in its debug data is not mistaken for a real export.
 *
 * @return list<string>
 */
function wasmExports(string $binary): array
{
    $offset = 8; // magic number and version

    $leb = function () use ($binary, &$offset): int {
        $value = 0;
        $shift = 0;
        do {
            $byte = ord($binary[$offset++]);
            $value |= ($byte & 0x7F) << $shift;
            $shift += 7;
        } while ($byte & 0x80);

        return $value;
    };

    while ($offset < strlen($binary)) {
        $id = ord($binary[$offset++]);
        $size = $leb();
        $end = $offset + $size;

        if ($id !== 7) {
            $offset = $end;

            continue;
        }

        $names = [];
        for ($count = $leb(); $count > 0; $count--) {
            $length = $leb();
            $names[] = substr($binary, $offset, $length);
            $offset += $length;
            $offset++; // export kind
            $leb(); // index
        }

        return $names;
    }

    return [];
}

test('simon 頁可開啟並含遊戲畫布', function () {
    $this->get(route('simon'))
        ->assertOk()
        ->assertSee('data-simon', false)
        ->assertSee('width="360"', false)
        ->assertSee('aria-live="polite"', false)
        ->assertSee('Simon Says')
        ->assertSee('WebAssembly');
});

test('simon wasm 檔存在且為 wasm 且匯出必要函式', function () {
    $path = resource_path('wasm/simon.wasm');

    expect($path)->toBeFile();

    $binary = file_get_contents($path);

    expect(substr($binary, 0, 4))->toBe("\0asm")
        ->and(wasmExports($binary))->toContain(
            'memory', 'frame_ptr', 'tick', 'pointer_down', 'key_down', 'start', 'score', 'phase', 'init', 'lit_pad',
        );
});

test('simon 頁有預設關閉的聲音開關', function () {
    $this->get(route('simon'))
        ->assertOk()
        ->assertSee('data-simon-sound', false)
        ->assertSee('aria-pressed="false"', false)
        ->assertSee('聲音：關');
});

test('simon 頁有預設停用的音量滑桿', function () {
    $this->get(route('simon'))
        ->assertOk()
        ->assertSee('data-simon-sound-controls', false)
        ->assertSee('data-simon-volume', false)
        ->assertSee('type="range"', false)
        ->assertSee('min="0"', false)
        ->assertSee('max="100"', false)
        ->assertSee('step="5"', false)
        ->assertSee('value="50"', false)
        ->assertSee('disabled', false)
        ->assertSee('音量');
});

test('simon 頁說明滑鼠與鍵盤的玩法', function () {
    $this->get('/simon')
        ->assertOk()
        ->assertSee('data-simon-howto', false)
        ->assertSee('怎麼玩')
        ->assertSee('Enter')
        ->assertSee('空白鍵')
        ->assertSee('左上')
        ->assertSee('右下')
        ->assertSee('方向鍵');
});

test('simon 頁的說明與現有功能一致', function () {
    $this->get('/simon')
        ->assertOk()
        ->assertDontSee('只負責把像素搬到畫布')
        ->assertSee('Web Audio')
        ->assertDontSee('按 Enter 或空白鍵，開始遊戲')
        ->assertSee('點過畫面後');
});

test('simon 頁說明 Q W A S 鍵', function () {
    $this->get('/simon')
        ->assertOk()
        ->assertSee('<kbd>Q</kbd>', false)
        ->assertSee('<kbd>W</kbd>', false)
        ->assertSee('<kbd>A</kbd>', false)
        ->assertSee('<kbd>S</kbd>', false)
        ->assertSee('Q、W、A、S');
});

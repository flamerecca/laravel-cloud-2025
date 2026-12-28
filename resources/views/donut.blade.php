<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', [
            'title' => 'ASCII 甜甜圈',
            'description' => '一個用字元畫出來的旋轉甜甜圈，每個影格都由 WebAssembly 計算。',
            'canonical' => route('donut'),
        ])
    </head>
    <body class="min-h-screen bg-terminal text-ink antialiased">
        <main class="mx-auto flex min-h-svh w-full max-w-3xl flex-col gap-10 px-6 py-12">
            <x-home-button />

            <header class="flex flex-col gap-3">
                <flux:heading size="xl" level="1" class="term-title">ASCII 甜甜圈</flux:heading>
                <flux:text>一個三維的環面，轉一圈、打上光，再用 12 種字元表現亮度。每個影格的幾何運算都在 WebAssembly 裡完成。</flux:text>
            </header>

            <section class="flex flex-col items-center gap-4">
                <pre
                    data-donut
                    tabindex="0"
                    role="img"
                    aria-label="用字元畫成的旋轉甜甜圈。拖曳可以轉動它，按空白鍵暫停或繼續。"
                    class="term-card w-full touch-none select-none overflow-hidden bg-surface p-4 text-center font-mono text-[0.6rem] leading-[1.05] text-phosphor sm:text-xs"
                ></pre>

                <div data-donut-fallback hidden class="w-full">
                    <flux:callout icon="exclamation-triangle" heading="這個瀏覽器無法執行甜甜圈" text="甜甜圈需要 WebAssembly。請改用較新版本的瀏覽器再試一次。" />
                </div>

                <div data-donut-controls class="flex w-full flex-col gap-4">
                    <p data-donut-stats class="text-center text-phosphor">載入中⋯</p>

                    <div class="flex items-center gap-4">
                        <label class="flex min-w-0 flex-1 items-center gap-3 text-sm text-ink-muted">
                            <span class="w-12 shrink-0">轉速</span>
                            <input type="range" data-donut-speed min="0" max="300" step="10" value="100" aria-label="轉速" class="min-w-0 flex-1 accent-phosphor">
                            <span data-donut-speed-value aria-hidden="true" class="w-12 text-right text-ink">100</span>
                        </label>
                        <button type="button" data-donut-pause aria-pressed="false" class="term-card px-3 py-1 text-sm text-ink-muted hover:text-ink">暫停</button>
                    </div>
                </div>
            </section>

            <section data-donut-howto class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">怎麼玩</flux:heading>
                <ul class="flex list-disc flex-col gap-2 pl-5 text-ink-muted">
                    <li>在甜甜圈上用滑鼠或手指拖曳，可以直接轉動它，放開後會繼續自己轉。</li>
                    <li>拉動轉速滑桿，從 0 停住一路加到三倍速。</li>
                    <li>點過畫面或滑桿後，按空白鍵可以暫停或繼續，暫停時仍然可以拖曳。</li>
                </ul>
            </section>

            <section class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">這個畫面由 WebAssembly 繪製</flux:heading>
                <flux:text>
                    環面上的每個取樣點，都由 Rust 編譯成的 WebAssembly 做旋轉、投影、深度比較與亮度計算，輸出一塊 80 欄 x 24 列的文字。瀏覽器的 JavaScript 只負責把這塊文字貼到畫面上並轉送拖曳。畫面上方的運算時間，就是 WebAssembly 算出一個影格的耗時。原始碼在專案的 <code>wasm/donut/</code>。
                </flux:text>
            </section>
        </main>
        @fluxScripts
    </body>
</html>

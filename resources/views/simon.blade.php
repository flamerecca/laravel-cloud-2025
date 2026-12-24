<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', [
            'title' => 'Simon Says',
            'description' => '記住四色按鈕的順序再照著按一遍，畫面與遊戲邏輯都由 WebAssembly 負責。',
            'canonical' => route('simon'),
        ])
    </head>
    <body class="min-h-screen bg-terminal text-ink antialiased">
        <main class="mx-auto flex min-h-svh w-full max-w-2xl flex-col gap-10 px-6 py-12">
            <x-home-button />

            <header class="flex flex-col gap-3">
                <flux:heading size="xl" level="1" class="term-title">Simon Says</flux:heading>
                <flux:text>記住四色按鈕亮起的順序，再照著按一遍。每過一回合就多一格，速度也會加快。</flux:text>
            </header>

            <section class="flex flex-col items-center gap-4">
                <canvas
                    data-simon
                    width="360"
                    height="360"
                    tabindex="0"
                    role="application"
                    aria-label="Simon Says 遊戲畫面。按數字鍵 1 到 4，或 Q、W、A、S，對應左上、右上、左下、右下四個按鈕，按 Enter 或空白鍵開始。"
                    class="term-card aspect-square w-full max-w-sm touch-none bg-surface"
                ></canvas>

                <div data-simon-fallback hidden class="w-full max-w-sm">
                    <flux:callout icon="exclamation-triangle" heading="這個瀏覽器無法執行遊戲" text="遊戲需要 WebAssembly。請改用較新版本的瀏覽器再試一次。" />
                </div>

                <p data-simon-status aria-live="polite" class="text-center text-phosphor">載入中⋯</p>

                <dl class="flex gap-8 text-sm text-ink-muted">
                    <div class="flex gap-2"><dt>分數</dt><dd data-simon-score class="text-ink">0</dd></div>
                    <div class="flex gap-2"><dt>最高分</dt><dd data-simon-best class="text-ink">0</dd></div>
                </dl>

                <div data-simon-sound-controls class="flex flex-wrap items-center justify-center gap-4">
                    <button type="button" data-simon-sound aria-pressed="false" class="term-card px-3 py-1 text-sm text-ink-muted hover:text-ink">聲音：關</button>

                    <label class="flex items-center gap-2 text-sm text-ink-muted">
                        <span>音量</span>
                        <input type="range" data-simon-volume min="0" max="100" step="5" value="50" disabled aria-label="音量" class="w-32 accent-phosphor disabled:opacity-40">
                        <span data-simon-volume-value aria-hidden="true" class="w-8 text-right text-ink">50</span>
                    </label>
                </div>
            </section>

            <section data-simon-howto class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">怎麼玩</flux:heading>
                <ul class="flex list-disc flex-col gap-2 pl-5 text-ink-muted">
                    <li>用滑鼠或觸控點中央的圓形，或按 <kbd>Enter</kbd>，開始遊戲。點過畫面後也可以按空白鍵。</li>
                    <li>看按鈕亮起的順序，等它播完，再照著按一遍。</li>
                    <li>用滑鼠或觸控直接點按鈕，或用鍵盤：<kbd>1</kbd> 左上、<kbd>2</kbd> 右上、<kbd>3</kbd> 左下、<kbd>4</kbd> 右下。</li>
                    <li>也可以用 <kbd>Q</kbd> 左上、<kbd>W</kbd> 右上、<kbd>A</kbd> 左下、<kbd>S</kbd> 右下，位置和四個按鈕的排列一致。</li>
                    <li>按錯或超過 3 秒沒按就結束，再按 <kbd>Enter</kbd> 重新開始。</li>
                    <li>目前不支援方向鍵。</li>
                </ul>
            </section>

            <section class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">這個畫面由 WebAssembly 繪製</flux:heading>
                <flux:text>
                    遊戲規則與每個影格的像素都由 Rust 編譯成的 WebAssembly 計算，瀏覽器的 JavaScript 負責把像素搬到畫布、轉送點擊與鍵盤，並用 Web Audio 合成聲音。原始碼在專案的 <code>wasm/simon/</code>。
                </flux:text>
                <flux:text>
                    手機沒有聲音時，請確認沒有開啟靜音開關，並把媒體音量調大。
                </flux:text>
            </section>
        </main>
        @fluxScripts
    </body>
</html>

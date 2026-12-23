<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', [
            'title' => 'Boids 鳥群模擬',
            'description' => '上千隻鳥各自遵守三條簡單規則，群體行為由 WebAssembly 即時計算。',
            'canonical' => route('boids'),
        ])
    </head>
    <body class="min-h-screen bg-terminal text-ink antialiased">
        <main class="mx-auto flex min-h-svh w-full max-w-3xl flex-col gap-10 px-6 py-12">
            <x-home-button />

            <header class="flex flex-col gap-3">
                <flux:heading size="xl" level="1" class="term-title">Boids 鳥群模擬</flux:heading>
                <flux:text>每隻鳥只遵守三條規則：不撞到鄰居、跟著鄰居飛、靠近鄰居。成千上萬隻一起跑，就長出鳥群的樣子。</flux:text>
            </header>

            <section class="flex flex-col items-center gap-4">
                <canvas
                    data-boids
                    width="640"
                    height="400"
                    tabindex="0"
                    role="application"
                    aria-label="Boids 鳥群模擬畫面。滑鼠移過畫面，鳥群會閃避。按住滑鼠或觸控可以吸引鳥群，按住 Shift 再按則是驅散，按空白鍵暫停或繼續。"
                    class="term-card aspect-[8/5] w-full touch-none bg-surface"
                ></canvas>

                <div data-boids-fallback hidden class="w-full">
                    <flux:callout icon="exclamation-triangle" heading="這個瀏覽器無法執行模擬" text="模擬需要 WebAssembly。請改用較新版本的瀏覽器再試一次。" />
                </div>

                <div data-boids-controls class="flex w-full flex-col gap-4">
                    <p data-boids-stats class="text-center text-phosphor">載入中⋯</p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="flex items-center gap-3 text-sm text-ink-muted sm:col-span-2">
                            <span class="w-12 shrink-0">數量</span>
                            <input type="range" data-boids-count min="50" max="10000" step="50" value="1000" aria-label="鳥的數量" class="min-w-0 flex-1 accent-phosphor">
                            <span data-boids-count-value aria-hidden="true" class="w-12 text-right text-ink">1000</span>
                        </label>
                        <label class="flex items-center gap-3 text-sm text-ink-muted">
                            <span class="w-12 shrink-0">分離</span>
                            <input type="range" data-boids-separation min="0" max="200" step="10" value="100" aria-label="分離強度" class="min-w-0 flex-1 accent-phosphor">
                        </label>
                        <label class="flex items-center gap-3 text-sm text-ink-muted">
                            <span class="w-12 shrink-0">對齊</span>
                            <input type="range" data-boids-alignment min="0" max="200" step="10" value="100" aria-label="對齊強度" class="min-w-0 flex-1 accent-phosphor">
                        </label>
                        <label class="flex items-center gap-3 text-sm text-ink-muted">
                            <span class="w-12 shrink-0">聚合</span>
                            <input type="range" data-boids-cohesion min="0" max="200" step="10" value="100" aria-label="聚合強度" class="min-w-0 flex-1 accent-phosphor">
                        </label>
                        <div class="flex items-center sm:justify-end">
                            <button type="button" data-boids-pause aria-pressed="false" class="term-card px-3 py-1 text-sm text-ink-muted hover:text-ink">暫停</button>
                        </div>
                    </div>
                </div>
            </section>

            <section data-boids-howto class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">怎麼玩</flux:heading>
                <ul class="flex list-disc flex-col gap-2 pl-5 text-ink-muted">
                    <li>滑鼠移過畫面，鳥群會閃避，不用按下去。</li>
                    <li>在畫面上按住滑鼠或觸控，鳥群會被吸引過來。</li>
                    <li>按住 <kbd>Shift</kbd> 再按，或用第二根手指，鳥群會被驅散。</li>
                    <li>點過畫面或滑桿後，按空白鍵可以暫停或繼續。</li>
                    <li>拉動數量滑桿，最多到 10000 隻，看看運算時間會不會跟著變長。</li>
                    <li>分離、對齊、聚合三條規則的強度都能調，試試把其中一條關掉。</li>
                </ul>
            </section>

            <section class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">這個畫面由 WebAssembly 繪製</flux:heading>
                <flux:text>
                    鳥群的每一步運算與每個影格的像素都由 Rust 編譯成的 WebAssembly 完成，瀏覽器的 JavaScript 只負責把像素搬到畫布並轉送滑鼠、觸控與鍵盤。畫面上方的運算時間，就是 WebAssembly 計算並繪製一個影格的耗時。原始碼在專案的 <code>wasm/boids/</code>。
                </flux:text>
            </section>
        </main>
        @fluxScripts
    </body>
</html>

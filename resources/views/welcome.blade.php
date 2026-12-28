<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => 'Recca Chao'])
    </head>
    <body class="min-h-screen bg-terminal text-ink antialiased">
        <canvas data-lidar aria-hidden="true" class="lidar-canvas pointer-events-none fixed inset-0 size-full"></canvas>
        <main class="relative z-10 mx-auto flex min-h-svh w-full max-w-6xl flex-col gap-16 px-6 py-10 lg:gap-24">
            <nav class="flex items-center justify-between gap-2">
                <div class="term-card flex size-10 shrink-0 items-center justify-center bg-surface text-sm font-semibold text-phosphor">
                    RC
                </div>
                @guest
                    @if (Route::has('login'))
                        <div class="flex items-center gap-2">
                            <flux:button :href="route('login')" size="sm" variant="ghost">Log in</flux:button>
                            @if (Route::has('register'))
                                <flux:button :href="route('register')" size="sm" variant="ghost">Register</flux:button>
                            @endif
                        </div>
                    @endif
                @endguest
            </nav>

            <section class="grid gap-10 lg:grid-cols-12 lg:items-end lg:gap-12">
                <div class="flex flex-col gap-4 lg:col-span-7">
                    <flux:text class="text-ink-muted">後端開發者、講師與社群推廣者</flux:text>
                    <h1 class="term-title hero-title font-semibold">Recca Chao</h1>
                </div>

                <div class="flex flex-col gap-4 lg:col-span-5">
                    <flux:text>
                        推廣各種後端技術，包含 Laravel 與 Kotlin 後端開發，關注自動化測試、程式碼品質與效能最佳化。擔任 Taiwan Kotlin User Group 管理者與 Taiwan Digital Rogue 共同主辦人，自 2024 年起授課，主題涵蓋 Laravel、Kotlin、n8n 工作流程自動化與網站安全。
                    </flux:text>

                    <flux:text>
                        曾在 LaravelConf Taiwan、COSCUP、JCConf Taiwan 與各地 DevFest 分享。目前以電子報分享 Filament 進階實戰與 Laravel 自動化測試的經驗。
                    </flux:text>

                    <div>
                        <flux:button href="#courses" variant="primary">查看課程</flux:button>
                    </div>

                    <ul class="link-rows flex flex-col">
                        @foreach ([
                            ['label' => '個人名片', 'href' => 'https://gravatar.com/flamerecca'],
                            ['label' => 'GitHub', 'href' => 'https://github.com/flamerecca'],
                            ['label' => 'Laravel Rust Demo', 'href' => 'https://laravel-rust-demo-production-9kep7f.laravel.cloud/'],
                            ['label' => 'Simon Says', 'href' => route('simon'), 'internal' => true],
                            ['label' => 'Boids 鳥群模擬', 'href' => route('boids'), 'internal' => true],
                            ['label' => 'ASCII 甜甜圈', 'href' => route('donut'), 'internal' => true],
                        ] as $link)
                            <li>
                                <a href="{{ $link['href'] }}" @unless ($link['internal'] ?? false) target="_blank" rel="noopener" @endunless class="link-row flex items-center justify-between gap-4 py-3 text-lg">
                                    <span>{{ $link['label'] }}</span>
                                    <span class="link-row-arrow" aria-hidden="true">{{ ($link['internal'] ?? false) ? '→' : '↗' }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            <section id="courses" class="term-card flex scroll-mt-10 flex-col gap-8 bg-surface px-6 py-12 lg:px-10 lg:py-16">
                <div class="flex flex-col gap-2">
                    <flux:heading size="xl" level="2">課程</flux:heading>
                    <flux:text>想跟我學，可以從這裡開始。</flux:text>
                </div>
                <div data-courses class="grid gap-6 lg:grid-cols-2">
                    <a href="{{ route('courses.laravel') }}" class="term-card topic-card flex flex-col items-start gap-4 p-6" style="--topic-accent: #ff2d20">
                        <img src="{{ Vite::asset('resources/images/Laravel.png') }}" alt="Laravel" class="size-16 shrink-0 rounded-sm" />
                        <div class="flex flex-1 flex-col gap-2">
                            <flux:heading size="lg" level="3">Laravel 基礎</flux:heading>
                            <flux:text>從路由、Blade、Eloquent 到自動化測試，用 Laravel 做出第一個網站。</flux:text>
                        </div>
                        <span class="topic-card-arrow self-end text-xl text-phosphor" aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('courses.sdd') }}" class="term-card topic-card flex flex-col items-start gap-4 p-6" style="--topic-accent: #b5e853">
                        <span class="term-card flex size-16 shrink-0 items-center justify-center text-2xl text-phosphor" aria-hidden="true">{ }</span>
                        <div class="flex flex-1 flex-col gap-2">
                            <flux:heading size="lg" level="3">SDD 規格驅動開發</flux:heading>
                            <flux:text>先寫好 OpenAPI 契約，讓前後端與測試用同一份規格並行開發。</flux:text>
                        </div>
                        <span class="topic-card-arrow self-end text-xl text-phosphor" aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('courses.rust') }}" class="term-card topic-card flex flex-col items-start gap-4 p-6" style="--topic-accent: #f74c00">
                        <img src="{{ Vite::asset('resources/images/LaravelRust.png') }}" alt="Laravel Rust" class="size-16 shrink-0 rounded-sm" />
                        <div class="flex flex-1 flex-col gap-2">
                            <flux:heading size="lg" level="3">Laravel Rust 基礎</flux:heading>
                            <flux:text>從所有權與 Cargo 開始，學會用 Rust 寫出 Laravel 能呼叫的高效能模組。</flux:text>
                        </div>
                        <span class="topic-card-arrow self-end text-xl text-phosphor" aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('courses.pentest') }}" class="term-card topic-card flex flex-col items-start gap-4 p-6" style="--topic-accent: #38bdf8">
                        <span class="term-card flex size-16 shrink-0 items-center justify-center text-2xl text-phosphor" aria-hidden="true">&gt;_</span>
                        <div class="flex flex-1 flex-col gap-2">
                            <flux:heading size="lg" level="3">AI 滲透測試</flux:heading>
                            <flux:text>用 AI 輔助盤點攻擊面、掃描弱點並驗證修補，只在取得授權的系統上練習。</flux:text>
                        </div>
                        <span class="topic-card-arrow self-end text-xl text-phosphor" aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('courses.cloud') }}" class="term-card topic-card flex flex-col items-start gap-4 p-6" style="--topic-accent: #a78bfa">
                        <img src="{{ Vite::asset('resources/images/LaravelCloud.png') }}" alt="Laravel Cloud" class="size-16 shrink-0 rounded-sm bg-white" />
                        <div class="flex flex-1 flex-col gap-2">
                            <flux:heading size="lg" level="3">Laravel Cloud 部署</flux:heading>
                            <flux:text>從連接 GitHub 開始，把 Laravel 應用程式部署到 Laravel Cloud，並設定資料庫、佇列與網域。</flux:text>
                        </div>
                        <span class="topic-card-arrow self-end text-xl text-phosphor" aria-hidden="true">→</span>
                    </a>
                </div>
            </section>

            <section class="flex flex-col gap-6">
                <flux:heading size="lg" level="2">電子報</flux:heading>
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($topics as $topic)
                        <li>
                            <x-newsletter.topic-card :topic="$topic" />
                        </li>
                    @endforeach
                </ul>
            </section>
        </main>
        @fluxScripts
    </body>
</html>

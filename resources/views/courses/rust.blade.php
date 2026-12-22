<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', [
            'title' => 'Laravel Rust 基礎課程',
            'description' => '從所有權與 Cargo 開始，學會用 Rust 寫出 Laravel 能呼叫的高效能模組。',
            'canonical' => route('courses.rust'),
        ])
    </head>
    <body class="min-h-screen bg-terminal text-ink antialiased">
        <main class="mx-auto flex min-h-svh w-full max-w-2xl flex-col gap-12 px-6 py-12">
            <x-home-button />

            <header class="flex flex-col gap-3">
                <div class="flex items-center gap-4">
                    <span class="term-card flex size-12 shrink-0 items-center justify-center text-xl text-phosphor" aria-hidden="true">Rs</span>
                    <flux:heading size="xl" level="1" class="term-title">Laravel Rust 基礎</flux:heading>
                </div>
                <flux:text>從所有權與 Cargo 開始，學會用 Rust 寫出 Laravel 能呼叫的高效能模組。</flux:text>
            </header>

            <section class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">適合對象</flux:heading>
                <flux:text>會寫 Laravel，想學 Rust 來補強效能瓶頸或跨平台能力的後端工程師。</flux:text>
            </section>

            <section class="flex flex-col gap-4">
                <flux:heading size="lg" level="2">課程大綱</flux:heading>
                <ol class="grid gap-3 sm:grid-cols-2">
                    @foreach (['Rust 語法與 Cargo', '所有權與借用', '用 Rust 寫 Laravel 呼叫的模組', '編成 WebAssembly 放進網頁'] as $unit)
                        <li class="term-card flex items-center gap-3 p-4">
                            <span class="text-phosphor">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <flux:text>{{ $unit }}</flux:text>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="flex flex-col gap-3">
                <flux:heading size="lg" level="2">講師</flux:heading>
                <flux:text>
                    Recca Chao，後端開發者、講師與社群推廣者。擔任 Taiwan Kotlin User Group 管理者與 Taiwan Digital Rogue 共同主辦人，自 2024 年起授課，主題涵蓋 Laravel、Kotlin、n8n 工作流程自動化與網站安全。曾在 LaravelConf Taiwan、COSCUP、JCConf Taiwan 與各地 DevFest 分享。
                </flux:text>
            </section>
            <x-course.inquiry-form :course="\App\Enums\Course::Rust" />
        </main>
        @fluxScripts
    </body>
</html>
